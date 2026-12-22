import { Head, Link } from "@inertiajs/react";
import { ArrowRight } from "@phosphor-icons/react";
import { MarkerLink } from "@/components/blog/marker-link";
import { Badge } from "@/components/ui/badge";
import {
    AdminLayout,
    AdminMetric,
    AdminPageHeader,
    AdminPanelHeader,
} from "@/components/admin/admin-layout";

function PostStatusBadge({ status }) {
    const isPublished = status?.toLowerCase() === "published";

    return (
        <Badge
            variant="outline"
            className={`rounded-none border font-mono text-[10px] ${
                isPublished
                    ? "border-primary bg-background text-foreground"
                    : "border-border bg-muted text-foreground"
            }`}
        >
            {status || "DRAFT"}
        </Badge>
    );
}

export default function Dashboard({
    stats = null,
    recentPosts = [],
    categoriesCount = null,
    trashCount = null,
    pendingComments = null,
    views30d = null,
}) {
    const formatCount = (value) => value ?? "—";
    const metrics = [
        ["TOTAL POSTS", formatCount(stats?.total), `${formatCount(trashCount)} in Trash · ${formatCount(categoriesCount)} categories`],
        ["PUBLISHED", formatCount(stats?.published), "Published articles"],
        ["DRAFTS", formatCount(stats?.drafts), `${formatCount(stats?.scheduled)} scheduled`],
        ["PENDING COMMENTS", pendingComments ?? "—", `${views30d ?? "—"} views (30d)`],
    ];

    return (
        <>
            <Head title="Admin Overview — Anggit Ari Utomo" />
            <AdminLayout>
                <AdminPageHeader
                    title="Dashboard Overview"
                    description="Private management surface for blog posts, categories, scheduled publishing, comments, subscribers, and aggregate views."
                    actions={
                        <MarkerLink
                            href="/admin/posts?view=trash"
                            className="w-fit font-mono text-[11px] text-primary"
                        >
                            Open Trash ({formatCount(trashCount)})
                        </MarkerLink>
                    }
                />
                <section aria-label="Dashboard metrics" className="border-b p-4 sm:p-6">
                    <div className="grid grid-cols-2 divide-x divide-y border lg:grid-cols-4 lg:divide-y-0">
                        {metrics.map(([label, value, note]) => (
                            <AdminMetric key={label} label={label} value={value} note={note} />
                        ))}
                    </div>
                </section>
                <section className="grid grid-cols-1 gap-4 p-4 sm:gap-6 sm:p-6 lg:grid-cols-12">
                    <section className="flex min-w-0 flex-col border lg:col-span-8">
                        <AdminPanelHeader
                            title="Recently Updated Posts"
                            action={
                                <MarkerLink
                                    href="/admin/posts"
                                    icon={ArrowRight}
                                    className="font-mono text-[11px] text-primary"
                                >
                                    All Posts
                                </MarkerLink>
                            }
                        />
                        <div className="hidden grid-cols-12 border-b px-6 py-3 font-mono text-[10px] tracking-wide text-muted-foreground sm:grid lg:px-8">
                            <span className="col-span-6">TITLE &amp; CATEGORIES</span>
                            <span className="col-span-2">STATE</span>
                            <span className="col-span-2 text-right">UPDATED</span>
                            <span className="col-span-2 text-right">ACTION</span>
                        </div>
                        {recentPosts.length ? recentPosts.map((post) => (
                            <div
                                key={post.id}
                                className="grid grid-cols-1 items-center gap-2 border-b px-6 py-4 hover:bg-muted/30 sm:grid-cols-12 lg:px-8"
                            >
                                <div className="flex flex-col gap-1 sm:col-span-6">
                                    <span className="text-sm font-medium">{post.title}</span>
                                    <span className="font-mono text-[10px] text-muted-foreground">
                                        {(post.categories ?? []).join(" · ")}
                                    </span>
                                </div>
                                <div className="sm:col-span-2"><PostStatusBadge status={post.status} /></div>
                                <span className="font-mono text-[11px] text-muted-foreground sm:col-span-2 sm:text-right">
                                    {post.updatedAt ?? ""}
                                </span>
                                <Link
                                    href={`/admin/posts/${post.id}/edit`}
                                    className="inline-flex items-center gap-1 font-mono text-[11px] text-primary sm:col-span-2 sm:justify-end"
                                >
                                    Edit <ArrowRight aria-hidden="true" />
                                </Link>
                            </div>
                        )) : (
                            <div className="px-6 py-8 text-sm text-muted-foreground lg:px-8">
                                No posts yet. Create your first post to get started.
                            </div>
                        )}
                    </section>
                    <aside className="flex flex-col gap-4 lg:col-span-4">
                        <section id="pending-comments" className="border">
                            <AdminPanelHeader
                                title="Pending Comments"
                                action={<span className="font-mono text-[10px] text-muted-foreground">COMING SOON</span>}
                            />
                            <p className="px-6 py-5 text-sm text-muted-foreground">
                                Comment moderation will be available in a future phase.
                            </p>
                        </section>
                        <section id="first-party-views" className="border">
                            <AdminPanelHeader
                                title="First-Party Views"
                                action={<span className="font-mono text-[10px] text-muted-foreground">COMING SOON</span>}
                            />
                            <div className="flex flex-col gap-3 p-6 text-sm">
                                <div className="flex justify-between">
                                    <span className="text-muted-foreground">Last 30 days (aggregate)</span>
                                    <span className="font-mono tabular-nums">{views30d ?? "—"}</span>
                                </div>
                            </div>
                        </section>
                    </aside>
                </section>
            </AdminLayout>
        </>
    );
}
