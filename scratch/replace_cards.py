import os

target_dir = r"c:\Users\COMPUTER\Documents\NA\AI-Library-Assessment\resources\views"

replacements = {
    # general cards
    "border-slate-100 dark:border-slate-700/50 bg-white dark:bg-slate-800": "border-border bg-card text-card-foreground",
    "bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-700/50": "border border-border bg-card text-card-foreground",
    "bg-white dark:bg-slate-800 p-4 shadow-sm border border-slate-100 dark:border-slate-700/50": "bg-card text-card-foreground p-4 shadow-sm border border-border",
    "bg-white dark:bg-slate-800 shadow-2xl border border-slate-100 dark:border-slate-700/50": "bg-card text-card-foreground shadow-2xl border border-border",
    "bg-white/70 dark:bg-slate-800/80": "bg-background/80",
    "border-slate-150 dark:border-slate-700/50": "border-border",
    "border-slate-100 dark:border-slate-755": "border-border",
    "border-slate-100 dark:border-slate-700/50": "border-border",
    "border-slate-100 dark:border-slate-700/30": "border-border",
    "border-slate-100/30 dark:border-slate-700/30": "border-border",
    "border-slate-100/50 dark:border-slate-755": "border-border",
    "border-slate-100/50 dark:border-slate-750": "border-border",
    "bg-[#0f172a] hover:bg-slate-800": "bg-primary text-primary-foreground hover:bg-primary/90",
    
    # inputs & buttons
    "border-slate-250 dark:border-slate-600 bg-white dark:bg-slate-700/50": "border-input bg-background text-foreground placeholder:text-muted-foreground/60",
    "border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700/50": "border-input bg-background text-foreground placeholder:text-muted-foreground/60",
    "border-slate-200 dark:border-slate-650 bg-white dark:bg-slate-700/50": "border-input bg-background text-foreground placeholder:text-muted-foreground/60",
    "border-slate-200 dark:border-slate-650 bg-white dark:bg-slate-700": "border-input bg-background text-foreground",
    "border-slate-200 dark:border-slate-650": "border-input",
    "focus:border-[#2f54eb] focus:outline-none focus:ring-1 focus:ring-[#2f54eb]": "focus:border-ring focus:outline-none focus:ring-1 focus:ring-ring",
    
    # table headers
    "bg-slate-50/50 dark:bg-slate-900/30": "bg-muted text-muted-foreground",
    "bg-slate-50/50 text-left text-xs font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100": "bg-muted text-left text-xs font-bold uppercase tracking-wider text-muted-foreground border-b border-border",
    "text-slate-400 border-b border-slate-100 dark:border-slate-700/50": "text-muted-foreground border-b border-border",
    "text-slate-400 border-b border-border": "text-muted-foreground border-b border-border",
    
    # helper classes
    "bg-slate-50 dark:bg-slate-900/30": "bg-muted text-foreground",
    "bg-slate-50 dark:bg-slate-900/20": "bg-muted",
    "bg-slate-55 dark:bg-slate-900/20": "bg-muted",
    "bg-slate-50 dark:bg-slate-900": "bg-muted",
    "bg-slate-100 dark:bg-slate-900": "bg-muted",
    "bg-slate-50 dark:bg-slate-800": "bg-muted",
    "bg-slate-100 dark:bg-slate-800": "bg-muted",
    "bg-slate-100 dark:bg-slate-700": "bg-muted",
    
    # badges / status tags
    "text-[#3b82f6] dark:text-blue-400 bg-blue-50 dark:bg-blue-950/50": "text-primary bg-primary/10",
    "text-[#3b82f6] dark:text-blue-400": "text-primary",
    "bg-blue-50 dark:bg-blue-950/50": "bg-primary/10",
    
    # catalog import view specific replacements
    "bg-[#2f54eb]/10 text-[#2f54eb]": "bg-primary/10 text-primary",
    "text-slate-800": "text-foreground",
    "text-slate-500": "text-muted-foreground",
    "border-slate-350 bg-white text-slate-400": "border-input bg-card text-muted-foreground",
    "border-[#2f54eb] bg-[#2f54eb] text-white shadow-sm": "border-primary bg-primary text-primary-foreground shadow-sm",
    "border-slate-350 text-[#2f54eb] focus:ring-[#2f54eb]": "border-input text-primary focus:ring-ring",
    "divide-y divide-slate-100": "divide-y divide-border",
    "hover:bg-slate-50/50 transition": "hover:bg-muted/50 transition",
    "text-slate-650": "text-foreground/90",
    "text-slate-600": "text-foreground/80",
    "rounded-2xl border border-slate-100 bg-white p-8 text-center shadow-sm": "rounded-2xl border border-border bg-card text-card-foreground p-8 text-center shadow-sm",
    "bg-emerald-50 text-emerald-600 ring-4 ring-emerald-50": "bg-success/10 text-success ring-4 ring-success/20",
    "bg-[#2f54eb] px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-600 transition shadow-sm shadow-blue-500/10": "bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground hover:bg-primary/90 transition shadow-sm",
    "border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition": "border-border px-5 py-2.5 text-sm font-semibold text-foreground hover:bg-muted transition",
    "border-slate-200 px-3.5 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition": "border-border px-3.5 py-2 text-sm font-semibold text-foreground hover:bg-muted transition",
    "bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition shadow-sm": "bg-success px-4 py-2.5 text-sm font-semibold text-success-foreground hover:bg-success/90 transition shadow-sm",
    "border-red-200 bg-red-50 text-red-700": "border-destructive/20 bg-destructive/10 text-destructive",
    "border-emerald-200 bg-emerald-50 text-emerald-700": "border-success/20 bg-success/10 text-success",
    "border-2 border-dashed p-8 text-center transition duration-200": "border-2 border-dashed border-input p-8 text-center transition duration-200",
    "dragging ? 'border-[#2f54eb] bg-blue-50/30' : 'border-slate-300'": "dragging ? 'border-primary bg-primary/10' : 'border-input'",
    "text-[#2f54eb] font-semibold underline underline-offset-2 hover:text-blue-600 transition": "text-primary font-semibold underline underline-offset-2 hover:text-primary/90 transition",
    "text-slate-400": "text-muted-foreground",
    "bg-slate-200": "bg-border",

    # standalone white backgrounds and light borders (without dark mode classes)
    "class=\"overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm\"": "class=\"overflow-hidden rounded-2xl border border-border bg-card text-card-foreground shadow-sm\"",
    "class=\"mt-4 rounded-2xl border border-slate-150 p-5 bg-white shadow-sm transition\"": "class=\"mt-4 rounded-2xl border border-border p-5 bg-card text-card-foreground shadow-sm transition\"",
    "class=\"mt-1.5 block w-40 rounded-xl border border-slate-200 bg-white": "class=\"mt-1.5 block w-40 rounded-xl border border-input bg-background text-foreground",
    "class=\"mt-3 block w-full rounded-xl border border-slate-200 bg-white": "class=\"mt-3 block w-full rounded-xl border border-input bg-background text-foreground",
    "class=\"rounded-xl border border-slate-100/60 bg-white p-4 shadow-sm\"": "class=\"rounded-xl border border-border bg-card text-card-foreground p-4 shadow-sm\"",
    "class=\"w-72 rounded-xl border border-slate-200 bg-white py-2.5": "class=\"w-72 rounded-xl border border-input bg-background text-foreground placeholder:text-muted-foreground/60 py-2.5",
    "class=\"rounded-xl border border-slate-200 bg-white px-3.5": "class=\"rounded-xl border border-input bg-background text-foreground px-3.5",
    "class=\"absolute right-2 top-2 z-10 hidden rounded-xl bg-white/90 p-1.5 text-foreground/80 shadow-sm ring-1 ring-slate-200 backdrop-blur transition hover:bg-white hover:text-slate-900 group-hover:block\"": "class=\"absolute right-2 top-2 z-10 hidden rounded-xl bg-card/90 p-1.5 text-foreground shadow-sm ring-1 ring-border backdrop-blur transition hover:bg-muted hover:text-foreground group-hover:block\"",
    "class=\"block rounded-2xl bg-white p-4 shadow-sm border border-slate-100/60": "class=\"block rounded-2xl bg-card text-card-foreground p-4 shadow-sm border border-border",
    "border border-slate-300 bg-white": "border border-input bg-background text-foreground",
    "class=\"rounded-xl bg-white p-6 shadow\"": "class=\"rounded-xl bg-card text-card-foreground p-6 shadow border border-border\"",
}

for root, dirs, files in os.walk(target_dir):
    for file in files:
        if file.endswith(".blade.php"):
            path = os.path.join(root, file)
            with open(path, "r", encoding="utf-8") as f:
                content = f.read()
            
            original = content
            for src, dest in replacements.items():
                content = content.replace(src, dest)
            
            if content != original:
                print(f"Updating: {path}")
                with open(path, "w", encoding="utf-8") as f:
                    f.write(content)
