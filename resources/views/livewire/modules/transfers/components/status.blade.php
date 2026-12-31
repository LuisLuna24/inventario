<span @class([
    'inline-flex whitespace-nowrap rounded-md px-2.5 py-1 text-xs font-semibold',
    'bg-slate-100 text-slate-700 dark:bg-zinc-800 dark:text-zinc-300' => $transfer->status->equals(\App\States\Transfer\Saved::class),
    'bg-sky-100 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300' => $transfer->status->equals(\App\States\Transfer\Requested::class),
    'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300' => $transfer->status->equals(\App\States\Transfer\Rejected::class),
    'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300' => $transfer->status->equals(\App\States\Transfer\Sent::class),
    'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' => $transfer->status->equals(\App\States\Transfer\Received::class),
])>{{ $transfer->status->label() }}</span>
