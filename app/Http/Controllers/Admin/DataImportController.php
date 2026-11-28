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
    private function requireAdmin(){$user=Auth::user();if(!$user||!$user->is_admin)abort(403);return $user;}
    public function index(){$this->requireAdmin();$files=[];$p=storage_path('data-files');if(is_dir($p)){foreach(scandir($p) as $f){if(str_ends_with($f,'.xlsx')){$files[]=['name'=>$f,'size'=>filesize($p.'/'.$f),'modified'=>date('Y-m-d H:i',filemtime($p.'/'.$f))];}}}return Inertia::render('Admin/DataImport',['files'=>$files,'stats'=>['questions'=>DB::table('db_questions')->count(),'options'=>DB::table('options')->count(),'kr_texts'=>DB::table('kr_texts')->count(),'values'=>DB::table('option_values')->count()]]);}
    // Still Open #32(b), 23 Oct 2026 -- was trusting the client-supplied filename verbatim
    // (a classic path-traversal shape, e.g. "../../.env"); now sanitized to a safe name built
    // from the basename only, with any character outside [A-Za-z0-9_.-] stripped, since the
    // import handlers below still match on substrings of the real original name (e.g.
    // "Full_KR2_GOAL"/"Property") -- a fully randomized name would break that matching.
    private function safeImportFilename(string $original): string{$base=basename($original);$safe=preg_replace('/[^A-Za-z0-9_.-]/','_',$base);$safe=ltrim($safe,'.');return $safe===''?('upload_'.time().'.xlsx'):$safe;}
    public function upload(Request $r){$this->requireAdmin();$r->validate(['file'=>'required|file|mimes:xlsx,xls']);$p=storage_path('data-files');if(!is_dir($p))mkdir($p,0755,true);$f=$r->file('file');$safeName=$this->safeImportFilename($f->getClientOriginalName());$f->move($p,$safeName);return back()->with('status','File uploaded: '.$safeName);}
    public function importFile(Request $r){$this->requireAdmin();$fn=$r->filename?basename($r->filename):null;if(!$fn)return back()->withErrors(['file'=>'No filename']);$file=storage_path('data-files/'.$fn);if(!file_exists($file))return back()->withErrors(['file'=>$fn.' not found']);if(str_contains($fn,'Full_KR2_GOAL'))return $this->importKrData($file);if(str_contains($fn,'Property'))return $this->importProperties($file);return back()->with('status','File noted: '.$fn);}
    // 26 Nov 2026 -- this handler used to delete and rebuild the ENTIRE db_questions/options/
    // kr_texts/option_values/option_value_map/votes catalog from the old 3-question scheme
    // (DB1=Ownership Structure, DB2=Early Exit Mechanism, DB3=Distress Exit Mechanism). The
    // 24 Nov 2026 restoration replaced that catalog with the real 5-question DB basket, built
    // and verified live -- this handler was never updated to match, so running it today would
    // have silently wiped the restored catalog (and every group's votes with it) and put the
    // old scheme back. That function is now fully covered by database/data/
    // restored_consensus_engine_data.php + KrTextsSeeder.php, already verified live this
    // session -- nothing new needs building here. Neutralized rather than left live.
    private function importKrData($file){return back()->withErrors(['file'=>'This import is retired -- the question/option/KR-text catalog is now seeded by the 24 Nov 2026 restoration (database/data/restored_consensus_engine_data.php), not this xlsx. Running it would have deleted the live 5-question catalog and every group\'s votes with it.']);}
    private function importProperties($file){$ss=\PhpOffice\PhpSpreadsheet\IOFactory::load($file);$ws=$ss->getSheetByName('Property Data Template');if(!$ws)return back()->withErrors(['file'=>'Sheet not found']);$ws2=$ss->getSheetByName('DB Field Reference');if(!$ws2)return back()->withErrors(['file'=>'DB Field Reference not found']);$rows=$ws->toArray(null,true,true,false);$refRows=$ws2->toArray(null,true,true,false);$labelToDb=[];foreach($refRows as $row){if(isset($row[1])&&isset($row[2])&&$row[1]&&$row[2]&&$row[2]!=='Database Column (properties table)'){$labelToDb[trim($row[1])]=trim($row[2]);}}$fieldNames=[];foreach($rows as $i=>$row){if(isset($row[1])&&$row[1]&&$row[1]!=='Field Name'&&$i>3){$label=trim($row[1]);if(isset($labelToDb[$label])){$fieldNames[$i]=['label'=>$label,'db'=>$labelToDb[$label]];}}}$imported=0;for($col=2;$col<=6;$col++){$propData=[];foreach($fieldNames as $rowIdx=>$field){$value=$rows[$rowIdx][$col]??null;if($value!==null&&$value!==''){if(in_array(strtolower((string)$value),['yes','no'])){$value=strtolower($value)==='yes';}$propData[$field['db']]=$value;}}if(empty($propData)||!isset($propData['city']))continue;$propData['id']=Str::uuid()->toString();$propData['admin_status']='approved';$propData['is_active']=true;$propData['interest_count']=0;$propData['created_at']=now();$propData['updated_at']=now();DB::table('properties')->insert($propData);$imported++;}$total=DB::table('properties')->count();return back()->with('status',"Properties: $imported — Total: $total");}
}
