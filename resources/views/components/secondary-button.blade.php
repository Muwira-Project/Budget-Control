<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center rounded-xl border border-slate-200/90 bg-gradient-to-b from-white to-slate-50 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-slate-700 shadow-[0_3px_0_0_#cbd5e1,0_6px_12px_-4px_rgba(15,23,42,0.08),inset_0_1px_0_0_#ffffff] transition-all duration-150 hover:-translate-y-0.5 hover:border-slate-300 hover:to-slate-100 focus:outline-none focus:ring-4 focus:ring-brand-500/10 active:translate-y-0.5 active:shadow-[0_1px_0_0_#cbd5e1] disabled:opacity-50']) }}>
    {{ $slot }}
</button>
