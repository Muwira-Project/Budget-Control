@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-xl border-slate-200/90 bg-slate-50/75 shadow-[inset_0_2px_4px_rgba(15,23,42,0.05),0_1px_0_rgba(255,255,255,0.9)] transition-all focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/15 focus:shadow-[0_4px_14px_-4px_rgba(18,144,92,0.18)]']) }}>
