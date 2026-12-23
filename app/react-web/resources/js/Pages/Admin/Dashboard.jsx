import { Head, Link } from "@inertiajs/react";
import { ArrowRightIcon } from "@phosphor-icons/react";
import { AdminActionLink } from "@/components/admin/admin-action-link";
import { AdminPostTable } from "@/components/admin/admin-post-table";
import { MarkerLink } from "@/components/blog/marker-link";
import {
    AdminLayout,
    AdminMetric,
    AdminPageHeader,
    AdminPanelHeader,
} from "@/components/admin/admin-layout";

export default function Dashboard({
    stats = null,
    recentPosts = [],
    categoriesCount = null,
    trashCount = null,
    pendingComments = null,
    recentPendingComments = [],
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
                        <div className="flex flex-wrap items-center gap-4">
                            <AdminActionLink href="/admin/posts/create">Create Post</AdminActionLink>
                            <AdminActionLink href="/admin/categories">Manage Categories</AdminActionLink>
                            <AdminActionLink href="/admin/posts?view=trash">
                                Open Trash ({formatCount(trashCount)})
                            </AdminActionLink>
                        </div>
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
                                    icon={ArrowRightIcon}
                                    iconClassName="transition-transform duration-200 group-hover:translate-x-1 group-focus-visible:translate-x-1"
                                    className="font-mono text-xs text-primary sm:text-sm"
                                >
                                    All Posts
                                </MarkerLink>
                            }
                        />
                        <AdminPostTable
                            posts={recentPosts}
                            emptyMessage="No posts yet. Create your first post to get started."
                            className="border-x-0 border-b-0"
                        />
                    </section>
                    <aside className="flex flex-col gap-4 lg:col-span-4">
                        <section id="pending-comments" className="border">
                            <AdminPanelHeader
                                title="Pending Comments"
                                action={
                                    <MarkerLink
                                        href="/admin/comments?status=PENDING"
                                        className="font-mono text-xs text-primary"
                                    >
                                        Review {formatCount(pendingComments)}
                                    </MarkerLink>
                                }
                            />
                            {recentPendingComments.length ? (
                                <div className="divide-y">
                                    {recentPendingComments.map((comment) => (
                                        <Link
                                            key={comment.id}
                                            href="/admin/comments?status=PENDING"
                                            className="block px-6 py-4 hover:bg-muted/50"
                                        >
                                            <p className="font-mono text-xs font-medium">{comment.nickname}</p>
                                            <p className="mt-1 line-clamp-2 text-sm text-muted-foreground">{comment.content}</p>
                                            <p className="mt-2 font-mono text-[10px] text-muted-foreground">
                                                On: {comment.postTitle} · {comment.createdAt}
                                            </p>
                                        </Link>
                                    ))}
                                </div>
                            ) : (
                                <p className="px-6 py-5 text-sm text-muted-foreground">No comments are waiting for review.</p>
                            )}
                        </section>
                        <section id="first-party-views" className="border">
                            <AdminPanelHeader
                                title="First-Party Views"
                                    action={<MarkerLink href="/admin/analytics" className="font-mono text-xs text-primary">View analytics</MarkerLink>}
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
