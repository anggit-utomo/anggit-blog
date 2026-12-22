import { MarkerLink } from "@/components/blog/marker-link";

const navItems = [
    { label: "Home", href: "/" },
    { label: "Blog", href: "/blog" },
];

export function SiteHeader({ active = "Home" }) {
    return (
        <header className="sticky top-0 z-50 w-full border-b bg-white">
            <div className="mx-4 flex max-w-5xl items-center justify-between gap-4 border-x bg-white px-4 py-4 md:mx-auto sm:px-6">
                <MarkerLink
                    href="/"
                    className="font-mono text-sm font-medium tracking-wide text-primary"
                >
                    <span aria-hidden="true" className="size-3 bg-primary" />
                    <span className="hidden sm:inline">ANGGIT.UTOMO</span>
                    <span className="sm:hidden">ANGGIT</span>
                </MarkerLink>
                <nav aria-label="Primary" className="flex items-center gap-4 sm:gap-6">
                    {navItems.map((item) => (
                        <MarkerLink
                            key={item.label}
                            href={item.href}
                            active={item.label === active}
                            className={`font-mono text-xs transition-colors sm:text-sm ${
                                item.label === active
                                    ? "text-primary"
                                    : "text-muted-foreground hover:text-foreground"
                            }`}
                        >
                            {item.label}
                        </MarkerLink>
                    ))}
                </nav>
            </div>
        </header>
    );
}
