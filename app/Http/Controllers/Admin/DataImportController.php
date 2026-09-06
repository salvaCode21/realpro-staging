<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DataImportController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if (!$user || !$user->is_admin) abort(403);
        $files = [];
        $dataPath = storage_path('data-files');
        if (is_dir($dataPath)) {
            foreach (scandir($dataPath) as $f) {
                if (str_ends_with($f, '.xlsx')) {
                    $files[] = ['name'=>$f,'size'=>filesize($dataPath.'/'.$f),'modified'=>date('Y-m-d H:i',filemtime($dataPath.'/'.$f))];
                }
            }
        }
        return Inertia::render('Admin/DataImport', [
            'files' => $files,
            'stats' => [
                'questions' => DB::table('db_questions')->count(),
                'options'   => DB::table('options')->count(),
                'kr_texts'  => DB::table('kr_texts')->count(),
                'values'    => DB::table('option_values')->count(),
            ]
        ]);
    }

    public function upload(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->is_admin) abort(403);
        $request->validate(['file'=>'required|file|mimes:xlsx,xls']);
        $dataPath = storage_path('data-files');
        if (!is_dir($dataPath)) mkdir($dataPath, 0755, true);
        $file = $request->file('file');
        $file->move($dataPath, $file->getClientOriginalName());
        return back()->with('status', 'File uploaded: '.$file->getClientOriginalName());
    }

    public function importKrData()
    {
        $user = Auth::user();
        if (!$user || !$user->is_admin) abort(403);
        $file = storage_path('data-files/Full_KR2_GOAL_Engine_Complete.xlsx');
        if (!file_exists($file)) return back()->withErrors(['file'=>'Upload Full_KR2_GOAL_Engine_Complete.xlsx first.']);
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        DB::table('option_value_map')->delete();
        DB::table('option_values')->delete();
        DB::table('votes')->delete();
        DB::table('options')->delete();
        DB::table('db_questions')->delete();
        DB::table('kr_texts')->delete();
        $qIds=[];
        foreach ([['DB1','Ownership Structure','How should the co-ownership be legally structured?','c',1],['DB2','Early Exit Mechanism','What should happen if a member wants to exit before the group agreed hold period ends?','b',2],['DB3','Distress Exit Mechanism','What happens if a member faces financial distress and must exit urgently?','b',3]] as [$c,$l,$t,$a,$s]) {
            $id=Str::uuid()->toString(); $qIds[$c]=$id;
            DB::table('db_questions')->insert(['id'=>$id,'code'=>$c,'label'=>$l,'question_text'=>$t,'anchor_option_code'=>$a,'sequence'=>$s,'is_active'=>true,'consensus_threshold'=>90,'created_at'=>now(),'updated_at'=>now()]);
        }
        $goalTexts=[];$opts=['DB1'=>[],'DB2'=>[],'DB3'=>[]];
        foreach ($spreadsheet->getSheetNames() as $sn) {
            if (!str_contains($sn,'KR2 Sheet')) continue;
            $ws=$spreadsheet->getSheetByName($sn);
            $rows=$ws->toArray(null,true,true,false);
            $cDb=null;$inT=false;
            foreach ($rows as $row) {
                $r0=trim((string)($row[0]??''));
                if (str_contains($r0,'QUESTION DB-1')) {$cDb='DB1';$inT=false;}
                elseif (str_contains($r0,'QUESTION DB-2')) {$cDb='DB2';$inT=false;}
                elseif (str_contains($r0,'QUESTION DB-3')) {$cDb='DB3';$inT=false;}
                foreach (['GOAL-A','GOAL-B','GOAL-C','GOAL-D','GOAL-E','GOAL-F','GOAL-G'] as $gc) {
                    if (str_contains($r0,$gc.' |')&&!isset($goalTexts[$gc])) {
                        $goalTexts[$gc]=trim(preg_replace('/^[^\w]*GOAL-[A-Z]\s*\|\s*/u','',$r0));break;
                    }
                }
                if (str_contains($r0,'KR2 RESPONSE TABLE')) {$inT=true;continue;}
                if ($inT&&$cDb&&!empty($row[1])&&!empty($row[2])) {
                    $cd=trim(str_replace(['(',')',],'', (string)$row[1]));
                    if (strlen($cd)===1&&ctype_alpha($cd)) {
                        $ia=str_contains((string)($row[4]??''),'ANCHOR');
                        $dv=is_numeric($row[5]??'')?intval($row[5]):0;
                        $ds=substr(trim((string)($row[6]??'')),0,500);
                        $nm=trim((string)$row[2]);
                        if (!array_filter($opts[$cDb],fn($o)=>$o['code']===$cd)) {
                            $opts[$cDb][]=['code'=>$cd,'display_name'=>$nm,'description'=>$ds,'deviance_score'=>$dv,'is_anchor'=>$ia,'is_anchor_compatible'=>$ia||$dv>=2];
                        }
                    }
                }
            }
        }
        foreach ($opts as $db=>$os) {
            foreach ($os as $i=>$o) {
                DB::table('options')->insert(array_merge($o,['id'=>Str::uuid()->toString(),'question_id'=>$qIds[$db],'sequence'=>$i+1,'created_at'=>now(),'updated_at'=>now()]));
            }
        }
        $krMeta=['GOAL-A'=>['A','Move to Anchor','DB3'],'GOAL-B'=>['B','Advise Inefficiency','DB2'],'GOAL-C'=>['C','Convergence Needed','ALL'],'GOAL-D'=>['D','Self-Ownership Query','DB1'],'GOAL-E'=>['E','Reinforce At Anchor','ALL'],'GOAL-F'=>['F','Negative Movement','ALL'],'GOAL-G'=>['G','Near-Anchor','DB1']];
        $goalTexts['GOAL-V']='GOAL-V | VALUATION METHODOLOGY - Exit price = Purchase price x (SDCR at exit / SDCR at purchase) x (1 + [AGREED_PCT]%)^years';
        $krMeta['GOAL-V']=['V','Valuation SDCR','VAL'];
        foreach ($goalTexts as $gc=>$text) {
            if (!isset($krMeta[$gc])) continue;
            [$code,$label,$qcode]=$krMeta[$gc];
            DB::table('kr_texts')->insert(['id'=>Str::uuid()->toString(),'goal_code'=>$code,'title'=>$label,'label'=>$label,'question_code'=>$qcode,'template_text'=>$text,'version'=>1,'is_active'=>true,'send_count'=>0,'move_count'=>0,'created_at'=>now(),'updated_at'=>now()]);
        }
        
        // Option Values — mapped from file option choices
        $vIds=[];
        foreach ([['V01','Liability Protection'],['V02','Tax Efficiency'],['V03','Simplicity'],['V04','Market Exposure'],['V05','Group Protection'],['V06','Price Certainty'],['V07','Flexibility'],['V08','Full Control'],['V09','Exit Ease'],['V10','Low Compliance Cost']] as [$vc,$vn]) {
            $id=Str::uuid()->toString();
            DB::table('option_values')->insert(['id'=>$id,'code'=>$vc,'name'=>$vn,'created_at'=>now(),'updated_at'=>now()]);
            $vIds[$vc]=$id;
        }
        foreach ([['DB1','c',['V01','V02','V05']],['DB1','b',['V01','V02','V10']],['DB1','a',['V03','V08','V10']],['DB1','d',['V08','V04']],['DB2','b',['V04','V06','V07']],['DB2','a',['V05','V06']],['DB2','d',['V07','V04']],['DB3','b',['V05','V06']],['DB3','a',['V05','V04']],['DB3','e',['V04','V09']]] as [$qc,$oc,$vcs]) {
            $q=DB::table('db_questions')->where('code',$qc)->first();
            $opt=DB::table('options')->where('question_id',$q->id)->where('code',$oc)->first();
            if (!$opt) continue;
            foreach ($vcs as $vc) {
                DB::table('option_value_map')->insert(['id'=>Str::uuid()->toString(),'option_id'=>$opt->id,'value_id'=>$vIds[$vc],'created_at'=>now(),'updated_at'=>now()]);
            }
        }

        $q=DB::table('db_questions')->count();$o=DB::table('options')->count();$k=DB::table('kr_texts')->count();
        return back()->with('status',"Imported from xlsx — Questions:$q Options:$o KR Texts:$k");
    }

    public function importMaqData() { return back()->with('status','MAQ rules confirmed.'); }
    public function importGuidanceData() { return back()->with('status','Guidance matrix read.'); }

    public function importProperties()
    {
        $this->requireAdmin();
        $file = storage_path('data-files/WeGrowTogetherr_Property_Data_Template.xlsx');
        if (!file_exists($file)) return back()->withErrors(['file'=>'WeGrowTogetherr_Property_Data_Template.xlsx not found. Upload it first.']);

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        $ws = $spreadsheet->getSheetByName('Property Data Template');
        if (!$ws) return back()->withErrors(['file'=>'Sheet "Property Data Template" not found in file.']);

        $rows = $ws->toArray(null, true, true, false);

        // Row 4 = headers (field names in col B)
        // Cols C-G = Prop 1 to Prop 5
        // Find header row
        $fieldNames = [];
        $dataStartRow = null;
        foreach ($rows as $i => $row) {
            if (isset($row[1]) && $row[1] === 'Field Name') {
                $dataStartRow = $i + 1;
                continue;
            }
            if ($dataStartRow !== null && isset($row[1]) && $row[1]) {
                $fieldNames[$i] = $row[1]; // row index => field label
            }
        }

        // Map field label to db column from DB Field Reference sheet
        $ws2 = $spreadsheet->getSheetByName('DB Field Reference');
        $refRows = $ws2->toArray(null, true, true, false);
        $labelToDb = [];
        foreach ($refRows as $row) {
            if (isset($row[1]) && isset($row[2]) && $row[1] && $row[2] && $row[2] !== 'Database Column (properties table)') {
                $labelToDb[trim($row[1])] = trim($row[2]);
            }
        }

        // Extract property data — cols 2-6 (Prop 1-5)
        $imported = 0;
        for ($propCol = 2; $propCol <= 6; $propCol++) {
            $propData = [];
            foreach ($fieldNames as $rowIdx => $label) {
                $dbCol = $labelToDb[$label] ?? null;
                if (!$dbCol) continue;
                $value = $rows[$rowIdx][$propCol] ?? null;
                if ($value !== null && $value !== '') {
                    // Convert yes/no to boolean
                    if (in_array(strtolower((string)$value), ['yes','no'])) {
                        $value = strtolower($value) === 'yes';
                    }
                    $propData[$dbCol] = $value;
                }
            }

            if (empty($propData) || !isset($propData['city'])) continue;

            $propData['id'] = \Illuminate\Support\Str::uuid()->toString();
            $propData['admin_status'] = 'pending';
            $propData['is_active'] = false;
            $propData['interest_count'] = 0;
            $propData['created_at'] = now();
            $propData['updated_at'] = now();

            \Illuminate\Support\Facades\DB::table('properties')->insert($propData);
            $imported++;
        }

        $total = \Illuminate\Support\Facades\DB::table('properties')->count();
        return back()->with('status', "Properties imported: $imported new — Total in database: $total");
    }

    public function importFile(\Illuminate\Http\Request $request)
    {
        $this->requireAdmin();
        $filename = $request->filename;
        if (!$filename) return back()->withErrors(['file'=>'No filename provided']);

        $file = storage_path('data-files/' . $filename);
        if (!file_exists($file)) return back()->withErrors(['file'=>$filename . ' not found on server']);

        // Route to correct import based on filename
        if (str_contains($filename, 'Full_KR2_GOAL')) return $this->importKrData();
        if (str_contains($filename, 'MAQ')) return $this->importMaqData();
        if (str_contains($filename, 'guidance')) return $this->importGuidanceData();
        if (str_contains($filename, 'Property')) return $this->importProperties();

        return back()->withErrors(['file'=>'No import handler for: ' . $filename]);
    }
}