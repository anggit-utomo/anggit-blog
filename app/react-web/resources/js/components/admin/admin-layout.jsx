import { Link } from "@inertiajs/react";
import {
    Article,
    ArrowUpRight,
    ChartBar,
    ChatCircle,
    Folder,
    List,
    Plus,
    Users,
} from "@phosphor-icons/react";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from "@/components/ui/sheet";

const navigationItems = [
    { id: "overview", label: "Overview", href: "/admin", icon: ChartBar, enabled: true },
    { id: "posts", label: "Posts", href: "/admin/posts", icon: Article, enabled: true },
    { id: "categories", label: "Categories", href: "/admin/categories", icon: Folder, enabled: true },
    { id: "comments", label: "Comments", href: "/admin/comments", icon: ChatCircle, enabled: true },
    { id: "subscribers", label: "Subscribers", href: "/admin/subscribers", icon: Users, enabled: true },
    { id: "analytics", label: "Analytics", href: "/admin/analytics", icon: ChartBar, enabled: true },
];

function AdminSidebar({ activeItem }) {
    return (
        <div className="flex h-full flex-col justify-between bg-background">
            <div>
                <div className="flex h-16 items-center justify-between gap-2 border-b px-6">
                    <Link href="/admin" className="inline-flex items-center gap-2 font-mono text-sm font-medium tracking-wide">
                        <span className="size-3 bg-primary" aria-hidden="true" />
                        ANGGIT.UTOMO
                    </Link>
                    <Badge variant="outline" className="rounded-none font-mono text-[10px] tracking-wide">
                        ADMIN
                    </Badge>
                </div>
                <nav aria-label="Admin sidebar" className="flex flex-col gap-1 p-4">
                    <span className="px-2 py-1 font-mono text-[11px] tracking-wider text-muted-foreground">
                        MENU
                    </span>
                    {navigationItems.map(({ id, label, href, icon: Icon, enabled }) => {
                        if (!enabled) {
                            return (
                                    <span key={id} className="flex items-center justify-between px-3 py-2.5 font-mono text-xs text-muted-foreground">
                                    <span className="flex items-center gap-3"><Icon aria-hidden="true" />{label}</span>
                                    <Badge variant="outline" className="rounded-none px-1.5 py-0 text-[9px]">SOON</Badge>
                                </span>
                            );
                        }

                        const isActive = id === activeItem;

                        return (
                            <Link
                                key={id}
                                href={href}
                                aria-current={isActive ? "page" : undefined}
                                className={`flex items-center gap-3 px-3 py-2.5 font-mono text-xs transition-colors ${
                                    isActive
                                        ? "bg-primary text-primary-foreground"
                                        : "text-muted-foreground hover:bg-muted hover:text-foreground"
                                }`}
                            >
                                <Icon aria-hidden="true" />{label}
                            </Link>
                        );
                    })}
                </nav>
            </div>
            <div className="flex flex-col gap-3 border-t p-4">
                <Button
                    render={<a href="/" target="_blank" rel="noreferrer" />}
                    variant="outline"
                    className="h-auto justify-between rounded-none px-3 py-2.5 font-mono text-xs font-normal"
                >
                    View public site <ArrowUpRight aria-hidden="true" />
                </Button>
                <div className="flex justify-between px-1 font-mono text-[10px] text-muted-foreground">
                    <span>APP/ADMIN</span><span>AUTHENTICATED</span>
                </div>
            </div>
        </div>
    );
}

function AdminTopBar({ activeItem, breadcrumb }) {
    return (
        <header className="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b bg-background px-4 sm:px-6 lg:px-8">
            <div className="flex min-w-0 items-center gap-3">
                <Sheet>
                    <SheetTrigger render={<Button variant="outline" size="icon" className="lg:hidden" aria-label="Open navigation" />}>
                        <List aria-hidden="true" />
                    </SheetTrigger>
                    <SheetContent side="left" className="w-72 p-0">
                        <SheetHeader className="sr-only">
                            <SheetTitle>Admin navigation</SheetTitle>
                            <SheetDescription>Navigate between admin sections.</SheetDescription>
                        </SheetHeader>
                        <AdminSidebar activeItem={activeItem} />
                    </SheetContent>
                </Sheet>
                <span className="hidden truncate font-mono text-[11px] tracking-wide text-muted-foreground sm:block">
                    APP/ADMIN / {breadcrumb.toUpperCase()} · TZ: ASIA/JAKARTA
                </span>
            </div>
            <div className="flex shrink-0 items-center gap-2">
                <Button
                    render={<Link href="/admin/categories" aria-label="Manage Categories" />}
                    variant="outline"
                    size="icon"
                    className="rounded-none sm:hidden"
                >
                    <Folder aria-hidden="true" />
                </Button>
                <Button
                    render={<Link href="/admin/categories" />}
                    variant="outline"
                    className="hidden rounded-none font-mono text-xs sm:inline-flex"
                >
                    <Folder data-icon="inline-start" aria-hidden="true" />
                    Manage Categories
                </Button>
                <Button
                    render={<Link href="/admin/posts/create" aria-label="Create Post" />}
                    className="rounded-none font-mono text-xs"
                >
                    <Plus data-icon="inline-start" aria-hidden="true" />
                    <span className="hidden sm:inline">Create Post</span>
                    <span className="sm:hidden">Create</span>
                </Button>
            </div>
        </header>
    );
}

export function AdminLayout({ children, activeItem = "overview", breadcrumb = "Overview" }) {
    return (
        <div className="admin-shell min-h-screen bg-background text-foreground lg:flex lg:h-screen lg:overflow-hidden">
            <aside className="hidden w-64 shrink-0 border-r lg:sticky lg:top-0 lg:block lg:h-screen">
                <AdminSidebar activeItem={activeItem} />
            </aside>
            <div className="flex min-w-0 flex-1 flex-col lg:h-screen lg:min-h-0">
                <AdminTopBar activeItem={activeItem} breadcrumb={breadcrumb} />
                <main className="flex-1 lg:min-h-0 lg:overflow-y-auto">{children}</main>
                <footer className="flex flex-col justify-between gap-2 border-t bg-muted px-6 py-4 font-mono text-[10px] text-muted-foreground sm:flex-row lg:px-8">
                    <span>ANGGIT.UTOMO · APP/ADMIN</span>
                    <span>DOMAIN: APP/BLOG · REACT-WEB</span>
                </footer>
            </div>
        </div>
    );
}

export function AdminPageHeader({ title, description, actions }) {
    return (
        <section className="flex flex-col justify-between gap-4 border-b px-6 py-8 sm:flex-row sm:items-end lg:px-8">
            <div className="flex max-w-3xl flex-col gap-2">
                <h1 className="text-3xl font-semibold tracking-tight">{title}</h1>
                {description && <p className="max-w-prose text-sm leading-6 text-muted-foreground">{description}</p>}
            </div>
            {actions && <div className="flex flex-wrap items-center gap-3">{actions}</div>}
        </section>
    );
}

export function AdminPanelHeader({ title, action }) {
    return (
        <div className="flex items-center justify-between gap-4 border-b bg-muted px-6 py-4 lg:px-8">
            <h2 className="text-lg font-semibold">{title}</h2>
            {action && <div className="shrink-0">{action}</div>}
        </div>
    );
}

export function AdminMetric({ label, value, note }) {
    return (
        <div className="flex min-h-36 flex-col gap-2 p-6">
            <span className="font-mono text-[11px] tracking-wide text-muted-foreground">{label}</span>
            <span className="font-heading text-4xl font-semibold tabular-nums">{value}</span>
            {note && <span className="font-mono text-[11px] text-muted-foreground">{note}</span>}
        </div>
    );
}
