<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

// Found 19 Oct 2026, EC2 deploy prep: recovered from server-only code, same treatment as
// ImportKrData.php -- see that file's comment for the full story. Duplicates
// DataImportController::importProperties(), kept as a CLI fallback.
class ImportProperties extends Command
{
    protected $signature = "import:properties {--file=WeGrowTogetherr_Property_Data_Template_Filled.xlsx}";
    protected $description = "Import property listings from xlsx directly into PostgreSQL properties table";

    public function handle()
    {
        $filename = $this->option("file");
        $file = storage_path("data-files/$filename");
        if (!file_exists($file)) { $this->error("File not found: $file"); return 1; }

        $this->info("Loading: $file");
        $ss = IOFactory::load($file);

        $ws = $ss->getSheetByName("Property Data Template");
        if (!$ws) { $this->error("Sheet not found: Property Data Template"); return 1; }
        $ws2 = $ss->getSheetByName("DB Field Reference");
        if (!$ws2) { $this->error("Sheet not found: DB Field Reference"); return 1; }

        $rows = $ws->toArray(null,true,true,false);
        $refRows = $ws2->toArray(null,true,true,false);

        // Build label to db column map
        $labelToDb = [];
        foreach ($refRows as $row) {
            if (isset($row[1])&&isset($row[2])&&$row[1]&&$row[2]&&$row[2]!=="Database Column (properties table)") {
                $labelToDb[trim($row[1])] = trim($row[2]);
            }
        }

        // Find field rows
        $fieldNames = [];
        foreach ($rows as $i=>$row) {
            if (isset($row[1])&&$row[1]&&$row[1]!=="Field Name"&&$i>3) {
                $label = trim($row[1]);
                if (isset($labelToDb[$label])) {
                    $fieldNames[$i] = ["label"=>$label,"db"=>$labelToDb[$label]];
                }
            }
        }

        $imported = 0;
        for ($col=2; $col<=6; $col++) {
            $propData = [];
            foreach ($fieldNames as $rowIdx=>$field) {
                $value = $rows[$rowIdx][$col] ?? null;
                if ($value !== null && $value !== "") {
                    if (in_array(strtolower((string)$value),["yes","no"])) {
                        $value = strtolower($value) === "yes";
                    }
                    $propData[$field["db"]] = $value;
                }
            }
            if (empty($propData) || !isset($propData["city"])) continue;
            $propData["id"] = Str::uuid()->toString();
            $propData["admin_status"] = "approved";
            $propData["is_active"] = true;
            $propData["interest_count"] = 0;
            $propData["created_at"] = now();
            $propData["updated_at"] = now();
            DB::table("properties")->insert($propData);
            $imported++;
            $this->info("Imported property: ".($propData["property_title"] ?? "Row $col"));
        }

        $this->info("Properties imported: $imported");
        $this->info("Total in database: ".DB::table("properties")->count());
        return 0;
    }
}
