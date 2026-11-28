<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

// Found 19 Oct 2026, EC2 deploy prep: this command existed only on the production server
// (namespaced App\Commands, registered via an app/Console/Kernel.php that was also
// server-only and never committed) -- recovered here under Laravel's standard
// App\Console\Commands auto-discovery path instead, so it's no longer at risk of being lost
// and no longer depends on the Kernel.php file this app's bootstrap/app.php never loads.
// Duplicates the same import logic DataImportController::importKrData() already runs from
// the admin web UI -- kept as a CLI fallback for re-running an import without the UI, not
// the primary path.
class ImportKrData extends Command
{
    protected $signature = "import:kr-data";
    protected $description = "Import KR questions options and GOAL texts from xlsx directly into PostgreSQL";

    // 26 Nov 2026 -- retired. This command deleted and rebuilt the ENTIRE db_questions/
    // options/kr_texts/option_values/option_value_map/votes catalog from the old 3-question
    // scheme (DB1=Ownership Structure, DB2=Early Exit Mechanism, DB3=Distress Exit Mechanism).
    // The 24 Nov 2026 restoration replaced that catalog with the real, verified-live 5-question
    // DB basket -- running this command today would have silently wiped it and every group's
    // votes with it, putting the old scheme back. Fully superseded by database/data/
    // restored_consensus_engine_data.php + KrTextsSeeder.php -- nothing new needs building here.
    public function handle()
    {
        $this->error("This import is retired -- the question/option/KR-text catalog is now seeded by the 24 Nov 2026 restoration (database/data/restored_consensus_engine_data.php), not this xlsx. Running it would have deleted the live 5-question catalog and every group's votes with it.");
        return 1;
    }

    private function unused_legacyImport()
    {
        $file = storage_path("data-files/Full_KR2_GOAL_Engine_Complete.xlsx");
        if (!file_exists($file)) { $this->error("File not found: $file"); return 1; }

        $this->info("Loading: $file");
        $ss = IOFactory::load($file);

        DB::table("option_value_map")->delete();
        DB::table("option_values")->delete();
        DB::table("votes")->delete();
        DB::table("options")->delete();
        DB::table("db_questions")->delete();
        DB::table("kr_texts")->delete();
        $this->info("Cleared existing data");

        $qIds = [];
        foreach ([
            ["DB1","Ownership Structure","How should the co-ownership be legally structured? Each option has different implications for liability, taxation, and management.","c",1],
            ["DB2","Early Exit Mechanism","What should happen if a member wants to exit before the group agreed hold period ends?","b",2],
            ["DB3","Distress Exit Mechanism","What happens if a member faces financial distress and must exit urgently before the agreed hold period?","b",3],
        ] as [$code,$label,$text,$anchor,$seq]) {
            $id = Str::uuid()->toString(); $qIds[$code] = $id;
            DB::table("db_questions")->insert(["id"=>$id,"code"=>$code,"label"=>$label,"question_text"=>$text,"anchor_option_code"=>$anchor,"sequence"=>$seq,"is_active"=>true,"consensus_threshold"=>90,"created_at"=>now(),"updated_at"=>now()]);
        }
        $this->info("DB Questions inserted: 3");

        $goalTexts = []; $opts = ["DB1"=>[],"DB2"=>[],"DB3"=>[]];
        foreach ($ss->getSheetNames() as $sn) {
            if (!str_contains($sn,"KR2 Sheet")) continue;
            $ws = $ss->getSheetByName($sn);
            $rows = $ws->toArray(null,true,true,false);
            $cDb = null; $inT = false;
            foreach ($rows as $row) {
                $r0 = trim((string)($row[0]??""));
                if (str_contains($r0,"QUESTION DB-1")) { $cDb="DB1"; $inT=false; }
                elseif (str_contains($r0,"QUESTION DB-2")) { $cDb="DB2"; $inT=false; }
                elseif (str_contains($r0,"QUESTION DB-3")) { $cDb="DB3"; $inT=false; }
                foreach (["GOAL-A","GOAL-B","GOAL-C","GOAL-D","GOAL-E","GOAL-F","GOAL-G"] as $gc) {
                    if (str_contains($r0,$gc." |") && !isset($goalTexts[$gc])) {
                        $goalTexts[$gc] = trim(preg_replace("/^[^\w]*GOAL-[A-Z]\s*\|\s*/u","",$r0)); break;
                    }
                }
                if (str_contains($r0,"KR2 RESPONSE TABLE")) { $inT=true; continue; }
                if ($inT && $cDb && !empty($row[1]) && !empty($row[2])) {
                    $cd = trim(str_replace(["(",")",],"", (string)$row[1]));
                    if (strlen($cd)===1 && ctype_alpha($cd)) {
                        $ia = str_contains((string)($row[4]??""),"ANCHOR");
                        $dv = is_numeric($row[5]??"")?intval($row[5]):0;
                        $ds = substr(trim((string)($row[6]??"")),0,500);
                        $nm = trim((string)$row[2]);
                        if (!array_filter($opts[$cDb],fn($o)=>$o["code"]===$cd)) {
                            $opts[$cDb][] = ["code"=>$cd,"display_name"=>$nm,"description"=>$ds,"deviance_score"=>$dv,"is_anchor"=>$ia,"is_anchor_compatible"=>$ia||$dv>=2];
                        }
                    }
                }
            }
        }

        foreach ($opts as $db=>$os) {
            foreach ($os as $i=>$o) {
                DB::table("options")->insert(array_merge($o,["id"=>Str::uuid()->toString(),"question_id"=>$qIds[$db],"sequence"=>$i+1,"created_at"=>now(),"updated_at"=>now()]));
            }
        }
        $this->info("Options inserted: ".DB::table("options")->count());

        $krMeta = ["GOAL-A"=>["A","Move to Anchor","DB3"],"GOAL-B"=>["B","Advise Inefficiency","DB2"],"GOAL-C"=>["C","Convergence Needed","ALL"],"GOAL-D"=>["D","Self-Ownership Query","DB1"],"GOAL-E"=>["E","Reinforce At Anchor","ALL"],"GOAL-F"=>["F","Negative Movement","ALL"],"GOAL-G"=>["G","Near-Anchor","DB1"],"GOAL-V"=>["V","Valuation SDCR","VAL"]];
        $goalTexts["GOAL-V"] = "GOAL-V | VALUATION — Exit price = Purchase price x (SDCR at exit / SDCR at purchase) x (1 + [AGREED_PCT]%)^years held";
        foreach ($goalTexts as $gc=>$text) {
            if (!isset($krMeta[$gc])) continue;
            [$code,$label,$qcode] = $krMeta[$gc];
            // Found 26 Oct 2026: this insert referenced "label"/"question_code", neither of
            // which exists on kr_texts (real columns: "title", "question_id" -- confirmed
            // against the one migration that ever created this table). This crashed every
            // single run of this import, CLI and admin-UI alike, leaving kr_texts permanently
            // empty -- see CLAUDE.md Still Open #46 for the full finding. question_id is a
            // NOT NULL FK but FireGoalEngine's own real lookup (DB::table('kr_texts')->
            // where('goal_code', ...)) never reads it, so any valid question id satisfies the
            // constraint without changing behavior; $qIds[DB1] is used for the texts whose
            // real scope is "ALL"/"VAL" (no single matching db_questions row exists for either).
            DB::table("kr_texts")->insert(["id"=>Str::uuid()->toString(),"goal_code"=>$code,"question_id"=>$qIds[$qcode] ?? $qIds["DB1"],"title"=>$label,"template_text"=>$text,"version"=>1,"is_active"=>true,"send_count"=>0,"move_count"=>0,"created_at"=>now(),"updated_at"=>now()]);
        }
        $this->info("KR Texts inserted: ".DB::table("kr_texts")->count());

        $vIds = [];
        $vSeq = 1;
        foreach ([["V01","Liability Protection"],["V02","Tax Efficiency"],["V03","Simplicity"],["V04","Market Exposure"],["V05","Group Protection"],["V06","Price Certainty"],["V07","Flexibility"],["V08","Full Control"],["V09","Exit Ease"],["V10","Low Compliance Cost"]] as [$vc,$vn]) {
            $id = Str::uuid()->toString();
            DB::table("option_values")->insert(["id"=>$id,"code"=>$vc,"name"=>$vn,"created_at"=>now(),"updated_at"=>now()]);
            $vIds[$vc] = $id;
        }
        foreach ([["DB1","c",["V01","V02","V05"]],["DB1","b",["V01","V02","V10"]],["DB1","a",["V03","V08","V10"]],["DB1","d",["V08","V04"]],["DB2","b",["V04","V06","V07"]],["DB2","a",["V05","V06"]],["DB2","d",["V07","V04"]],["DB3","b",["V05","V06"]],["DB3","a",["V05","V04"]],["DB3","e",["V04","V09"]]] as [$qc,$oc,$vcs]) {
            $q = DB::table("db_questions")->where("code",$qc)->first();
            $opt = DB::table("options")->where("question_id",$q->id)->where("code",$oc)->first();
            if (!$opt) continue;
            foreach ($vcs as $vc) {
                DB::table("option_value_map")->insert(["id"=>Str::uuid()->toString(),"option_id"=>$opt->id,"value_id"=>$vIds[$vc],"created_at"=>now(),"updated_at"=>now()]);
            }
        }
        $this->info("Option values mapped");
        $this->info("IMPORT COMPLETE");
        return 0;
    }
}
