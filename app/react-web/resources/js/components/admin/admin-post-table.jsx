import { router } from "@inertiajs/react";
import { AdminActionLink } from "@/components/admin/admin-action-link";
import { AdminStatusLabel } from "@/components/admin/admin-status-label";
import { Button } from "@/components/ui/button";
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
    return (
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
                                        className="rounded-none font-mono text-xs"
                                        onClick={() => router.post(`/admin/posts/${post.id}/restore`)}
                                    >
                                        Restore
                                    </Button>
                                ) : (
                                    <div className="flex justify-end gap-3">
                                        <Button
                                            type="button"
                                            variant="link"
                                            size="sm"
                                            className="h-auto rounded-none p-0 font-mono text-xs text-destructive"
                                            onClick={() => router.post(`/admin/posts/${post.id}/trash`)}
                                        >
                                            Trash
                                        </Button>
                                        <AdminActionLink href={`/admin/posts/${post.id}/edit`}>
                                            Edit
                                        </AdminActionLink>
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
    );
}
