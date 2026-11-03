<?php
use App\Models\DiningTable;
foreach (DiningTable::with('area:id,name,outlet_id')->get() as $t) {
  echo "table id={$t->id} no={$t->table_number} area={$t->dining_area_id} outlet=" . ($t->area->outlet_id ?? '-') . " status={$t->status} current_order_id=" . var_export($t->current_order_id, true) . "\n";
}
