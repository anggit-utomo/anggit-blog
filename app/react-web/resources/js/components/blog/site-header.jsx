const navItems = [
    { label: "Home", href: "/" },
    { label: "Blog", href: "/blog" },
    { label: "Contact", href: "#contact" },
];

export function SiteHeader({ active = "Home" }) {
    return (
        <header className="sticky top-0 z-50 w-full border-b bg-white">
            <div className="mx-4 flex max-w-5xl items-center justify-between gap-4 border-x bg-white px-4 py-4 md:mx-auto sm:px-6">
                <a
                    href="/"
                    className="inline-flex items-center gap-2 font-mono text-sm font-medium tracking-wide text-primary transition-opacity hover:opacity-70"
                >
                    <span aria-hidden="true" className="size-3 bg-primary" />
                    <span className="hidden sm:inline">ANGGIT.UTOMO</span>
                    <span className="sm:hidden">ANGGIT</span>
                </a>
                <nav aria-label="Primary" className="flex items-center gap-4 sm:gap-6">
                    {navItems.map((item) => {
                        const isActive = item.label === active;

                        return (
                            <a
                                key={item.label}
                                href={item.href}
                                aria-current={isActive ? "page" : undefined}
                                className={`pb-1 font-mono text-xs transition-colors sm:text-sm ${
                                    isActive
                                        ? "border-b border-primary text-primary"
                                        : "text-muted-foreground hover:text-foreground"
                                }`}
                            >
                                {item.label}
                            </a>
                        );
                    })}
                </nav>
            </div>
        </header>
    );
}
