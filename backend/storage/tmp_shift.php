<?php
use App\Models\Shift;
use App\Models\Register;
use App\Models\User;

foreach (Shift::with(['user:id,email','register:id,register_number,outlet_id'])->orderBy('id')->get() as $s) {
    echo "#{$s->id} outlet={$s->outlet_id} reg={$s->register_id}(" . ($s->register?->register_number ?? 'null') . " reg_outlet=" . ($s->register?->outlet_id ?? '-') . ") user={$s->user_id}(" . ($s->user?->email ?? '-') . ") status={$s->status} opened={$s->opened_at}" . PHP_EOL;
}
echo "registers=" . json_encode(Register::get(['id','outlet_id','register_number','current_shift_id'])->toArray()) . PHP_EOL;
$c = User::where('email','cashierardi@alfamart')->first();
echo "cashier=" . json_encode($c?->only(['id','email','current_outlet_id'])) . PHP_EOL;
