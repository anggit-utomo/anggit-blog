import { SiteFooter } from "@/components/blog/site-footer";
import { SiteHeader } from "@/components/blog/site-header";

export function SiteLayout({ active, children }) {
    return (
        <div className="min-h-screen bg-background text-foreground antialiased">
            <SiteHeader active={active} />
            <main>{children}</main>
            <SiteFooter />
        </div>
    );
}
