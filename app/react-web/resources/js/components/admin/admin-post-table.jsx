import { useState } from "react";
import { router } from "@inertiajs/react";
import { AdminActionLink } from "@/components/admin/admin-action-link";
import { AdminStatusLabel } from "@/components/admin/admin-status-label";
import { Button } from "@/components/ui/button";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { toast } from "@/components/ui/toast";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";

export function AdminPostTable({
    posts,
    emptyMessage = "No posts yet.",
    className = "",
    trash = false,
}) {
    const [action, setAction] = useState(null);
    const [mutationBusy, setMutationBusy] = useState(false);

    const confirmAction = () => {
        if (mutationBusy) return;
        const endpoint = action.type === "trash" ? "trash" : "restore";
        router.post(`/admin/posts/${action.post.id}/${endpoint}`, {}, {
            onStart: () => setMutationBusy(true),
            onSuccess: () => toast.add({
                type: "success",
                title: action.type === "trash" ? "Post moved to Trash" : "Post restored",
            }),
            onError: () => toast.add({ type: "error", title: "Could not update post" }),
            onFinish: () => setMutationBusy(false),
        });
    };

    return (
        <>
            <div className={`overflow-x-auto border ${className}`}>
                <Table>
                    <TableHeader className="bg-muted">
                        <TableRow>
                            <TableHead className="font-mono text-[10px]">TITLE &amp; SLUG</TableHead>
                            <TableHead className="font-mono text-[10px]">CATEGORIES</TableHead>
                            <TableHead className="font-mono text-[10px]">STATE</TableHead>
                            <TableHead className="font-mono text-[10px]">UPDATED</TableHead>
                            <TableHead className="text-right font-mono text-[10px]">ACTION</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {posts.length ? posts.map((post) => (
                            <TableRow key={post.id}>
                                <TableCell className="min-w-64">
                                    <div className="flex flex-col gap-1">
                                        <span className="font-medium">{post.title}</span>
                                        {post.slug && (
                                            <span className="font-mono text-[10px] text-muted-foreground">
                                                /{post.slug}
                                            </span>
                                        )}
                                    </div>
                                </TableCell>
                                <TableCell className="min-w-32 font-mono text-xs text-muted-foreground">
                                    {(post.categories ?? []).join(" · ") || "Uncategorized"}
                                </TableCell>
                                <TableCell><AdminStatusLabel status={post.status} /></TableCell>
                                <TableCell className="whitespace-nowrap font-mono text-xs tabular-nums text-muted-foreground">
                                    {post.status === "SCHEDULED"
                                        ? `Publishes ${post.publishedAt}`
                                        : post.updatedAt ?? ""}
                                </TableCell>
                                <TableCell className="text-right">
                                    {trash ? (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={mutationBusy}
                                            className="rounded-none font-mono text-xs"
                                            onClick={() => setAction({ type: "restore", post })}
                                        >
                                            Restore
                                        </Button>
                                    ) : (
                                        <div className="flex justify-end gap-3">
                                            <Button
                                                type="button"
                                                variant="link"
                                                size="sm"
                                                disabled={mutationBusy}
                                                className="h-auto rounded-none p-0 font-mono text-xs text-destructive"
                                                onClick={() => setAction({ type: "trash", post })}
                                            >
                                                Trash
                                            </Button>
                                            {mutationBusy ? (
                                                <span aria-disabled="true" className="font-mono text-xs text-muted-foreground">
                                                    Edit
                                                </span>
                                            ) : (
                                                <AdminActionLink href={`/admin/posts/${post.id}/edit`}>Edit</AdminActionLink>
                                            )}
                                        </div>
                                    )}
                                </TableCell>
                            </TableRow>
                        )) : (
                            <TableRow>
                                <TableCell colSpan={5} className="h-24 text-center text-sm text-muted-foreground">
                                    {emptyMessage}
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>
            <ConfirmDialog
                open={action !== null}
                onOpenChange={(open) => { if (!open) setAction(null); }}
                title={action?.type === "trash" ? "Move this post to Trash?" : "Restore this post?"}
                description={action?.type === "trash"
                    ? `“${action?.post.title ?? "This post"}” will be removed from public pages. You can restore it later.`
                    : `“${action?.post.title ?? "This post"}” will return to active posts.`}
                confirmLabel={action?.type === "trash" ? "Move to Trash" : "Restore post"}
                destructive={action?.type === "trash"}
                disabled={mutationBusy}
                onConfirm={confirmAction}
            />
        </>
    );
}
