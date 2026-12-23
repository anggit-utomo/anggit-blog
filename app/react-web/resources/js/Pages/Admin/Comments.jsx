import { Head, Link, router } from "@inertiajs/react";
import { AdminLayout, AdminPageHeader } from "@/components/admin/admin-layout";
import { Button } from "@/components/ui/button";
import { MarkerFilterGroup } from "@/components/blog/marker-filter-group";

const states = [
    { value: "PENDING", label: "Pending" },
    { value: "APPROVED", label: "Approved" },
    { value: "REJECTED", label: "Rejected" },
];

export default function Comments({ comments = [], status = "PENDING", counts = {} }) {
    const filters = states.map((item) => ({
        ...item,
        label: `${item.label} (${counts[item.value] ?? 0})`,
    }));

    return (
        <>
            <Head title="Comments · Admin" />
            <AdminLayout activeItem="comments" breadcrumb="Comments">
                <AdminPageHeader
                    title="Comments Moderation"
                    description="Reader comments stay pending until approved. Output is rendered as plain text; no email notifications are sent."
                />
                <section className="flex flex-wrap items-center justify-between gap-4 border-b bg-muted/30 px-4 py-4 sm:px-6">
                    <MarkerFilterGroup
                        ariaLabel="Filter comments by moderation state"
                        items={filters}
                        selectedValues={[status]}
                        onChange={(selected) => {
                            const next = selected.at(-1);
                            if (next) router.get("/admin/comments", { status: next }, { preserveState: true, preserveScroll: true });
                        }}
                    />
                    <span className="font-mono text-[10px] text-muted-foreground">ESCAPED OUTPUT · PARAMETERIZED SQL</span>
                </section>
                <section className="divide-y border-b">
                    {comments.length ? comments.map((comment) => (
                        <article key={comment.id} className="flex flex-col justify-between gap-5 p-4 sm:flex-row sm:items-start sm:p-6">
                            <div className="min-w-0 flex-1">
                                <div className="flex flex-wrap items-center gap-2 font-mono text-xs">
                                    <strong>{comment.nickname}</strong>
                                    <span className="text-muted-foreground">{comment.createdAt}</span>
                                    <span className="border px-1.5 py-0.5 text-[10px]">{comment.status}</span>
                                </div>
                                <p className="mt-3 whitespace-pre-wrap text-sm leading-6">{comment.content}</p>
                                <Link href={`/blog/${encodeURIComponent(comment.postSlug)}`} className="mt-3 inline-block text-xs text-muted-foreground underline">
                                    On: {comment.postTitle}
                                </Link>
                            </div>
                            <div className="flex shrink-0 gap-2">
                                {comment.status !== "APPROVED" && (
                                    <Button type="button" size="sm" className="rounded-none font-mono text-xs" onClick={() => router.post(`/admin/comments/${comment.id}/approve`)}>
                                        Approve
                                    </Button>
                                )}
                                {comment.status !== "REJECTED" && (
                                    <Button type="button" size="sm" variant="outline" className="rounded-none font-mono text-xs" onClick={() => router.post(`/admin/comments/${comment.id}/reject`)}>
                                        Reject
                                    </Button>
                                )}
                            </div>
                        </article>
                    )) : (
                        <p className="p-8 text-center text-sm text-muted-foreground">No {status.toLowerCase()} comments.</p>
                    )}
                </section>
            </AdminLayout>
        </>
    );
}
