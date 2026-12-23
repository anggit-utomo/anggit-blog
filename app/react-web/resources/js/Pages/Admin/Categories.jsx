import { Head, router, useForm } from "@inertiajs/react";
import { useState } from "react";
import { Archive, ArrowCounterClockwise, Plus } from "@phosphor-icons/react";
import { AdminLayout, AdminPageHeader } from "@/components/admin/admin-layout";
import { AdminActionLink } from "@/components/admin/admin-action-link";
import { Button } from "@/components/ui/button";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Input } from "@/components/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { toast } from "@/components/ui/toast";

export default function Categories({ categories = [], error = null }) {
    const { data, setData, post, processing, reset } = useForm({ name: "" });
    const [action, setAction] = useState(null);
    const [mutationBusy, setMutationBusy] = useState(false);
    const active = categories.filter((category) => category.status === "ACTIVE");
    const archived = categories.filter((category) => category.status === "ARCHIVED");

    const create = (event) => {
        event.preventDefault();
        if (processing || mutationBusy) return;
        setAction({ type: "create" });
    };

    const confirmAction = () => {
        if (action?.type === "create") {
            post("/admin/categories", {
                onStart: () => setMutationBusy(true),
                onSuccess: (page) => {
                    if (page.props.error) {
                        toast.add({ type: "error", title: "Category not added", description: page.props.error });
                        return;
                    }
                    reset();
                    toast.add({ type: "success", title: "Category added" });
                },
                onError: () => toast.add({ type: "error", title: "Could not add category" }),
                onFinish: () => setMutationBusy(false),
            });
            return;
        }

        const endpoint = action?.type === "archive" ? "archive" : "unarchive";
        router.post(`/admin/categories/${action.id}/${endpoint}`, {}, {
            onStart: () => setMutationBusy(true),
            onSuccess: (page) => {
                if (page.props.error) {
                    toast.add({ type: "error", title: page.props.error });
                    return;
                }
                toast.add({
                    type: "success",
                    title: action.type === "archive" ? "Category archived" : "Category restored",
                });
            },
            onError: () => toast.add({ type: "error", title: "Could not update category" }),
            onFinish: () => setMutationBusy(false),
        });
    };

    return (
        <>
            <Head title="Categories · Admin" />
            <AdminLayout activeItem="categories" breadcrumb="Categories">
                <AdminPageHeader
                    title="Categories"
                    description="Manage active categories and archive categories you no longer use."
                    actions={<AdminActionLink href="/admin/posts">All Posts</AdminActionLink>}
                />
                <section className="border-b p-4 sm:p-6">
                    <form onSubmit={create} className="flex max-w-xl flex-col gap-3 sm:flex-row">
                        <Input
                            aria-label="Category name"
                            disabled={processing || mutationBusy}
                            placeholder="New category name"
                            value={data.name}
                            onChange={(event) => setData("name", event.target.value)}
                            className="rounded-none border-input bg-background"
                        />
                        <Button disabled={processing || mutationBusy} className="shrink-0 rounded-none font-mono text-xs">
                            <Plus data-icon="inline-start" aria-hidden="true" /> Add Category
                        </Button>
                    </form>
                    {error && <p role="alert" className="mt-2 text-sm text-destructive">{error}</p>}
                </section>
                <section className="space-y-8 p-4 sm:p-6">
                    <CategoryTable
                        title="Active Categories"
                        categories={active}
                        onArchive={(category) => setAction({ type: "archive", ...category })}
                    />
                    <CategoryTable
                        title="Archived Categories"
                        categories={archived}
                        archived
                        onUnarchive={(category) => setAction({ type: "unarchive", ...category })}
                    />
                </section>
                <ConfirmDialog
                    open={action !== null}
                    onOpenChange={(open) => { if (!open) setAction(null); }}
                    title={
                        action?.type === "create" ? "Add this category?"
                            : action?.type === "archive" ? `Archive ${action?.name}?`
                                : `Restore ${action?.name}?`
                    }
                    description={
                        action?.type === "create" ? `Add “${data.name.trim()}” to the active categories?`
                            : action?.type === "archive"
                                ? "Posts will be reassigned to another active category or Uncategorized."
                                : "This category will be available for assigning to posts again."
                    }
                    confirmLabel={action?.type === "create" ? "Add category" : action?.type === "archive" ? "Archive" : "Restore"}
                    destructive={action?.type === "archive"}
                    disabled={processing || mutationBusy}
                    onConfirm={confirmAction}
                />
            </AdminLayout>
        </>
    );
}

function CategoryTable({ title, categories, archived = false, onArchive, onUnarchive }) {
    return (
        <section className="space-y-3">
            <h2 className="font-semibold">{title}</h2>
            <div className="overflow-x-auto border">
                <Table>
                    <TableHeader className="bg-muted">
                        <TableRow>
                            <TableHead className="font-mono text-[10px]">CATEGORY</TableHead>
                            <TableHead className="font-mono text-[10px]">SLUG</TableHead>
                            <TableHead className="font-mono text-[10px]">POSTS</TableHead>
                            <TableHead className="text-right font-mono text-[10px]">ACTION</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {categories.length ? categories.map((category) => (
                            <TableRow key={category.id}>
                                <TableCell className="font-medium">{category.name}</TableCell>
                                <TableCell className="font-mono text-xs text-muted-foreground">{category.slug}</TableCell>
                                <TableCell className="font-mono text-xs tabular-nums">{category.postCount}</TableCell>
                                <TableCell className="text-right">
                                    {archived ? (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={mutationBusy}
                                            onClick={() => onUnarchive(category)}
                                            className="rounded-none font-mono text-xs"
                                        >
                                            <ArrowCounterClockwise data-icon="inline-start" aria-hidden="true" /> Restore
                                        </Button>
                                    ) : (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={mutationBusy}
                                            onClick={() => onArchive(category)}
                                            className="rounded-none font-mono text-xs"
                                        >
                                            <span className="relative isolate inline-flex items-center gap-2 before:pointer-events-none before:absolute before:inset-x-[-3px] before:bottom-0 before:z-0 before:h-[0.8em] before:origin-left before:rotate-[-1.5deg] before:scale-x-0 before:bg-marker-highlight before:transition-transform before:duration-200 hover:before:scale-x-100 focus-visible:before:scale-x-100">
                                                <Archive data-icon="inline-start" aria-hidden="true" />
                                                <span className="relative z-10">Archive</span>
                                            </span>
                                        </Button>
                                    )}
                                </TableCell>
                            </TableRow>
                        )) : (
                            <TableRow><TableCell colSpan={4} className="h-20 text-center text-sm text-muted-foreground">No categories.</TableCell></TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>
        </section>
    );
}
