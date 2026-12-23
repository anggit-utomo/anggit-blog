import { Head, router, useForm } from "@inertiajs/react";
import { Archive, Plus } from "@phosphor-icons/react";
import { AdminLayout, AdminPageHeader } from "@/components/admin/admin-layout";
import { AdminActionLink } from "@/components/admin/admin-action-link";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

export default function Categories({ categories = [], error = null }) {
    const { data, setData, post, processing, reset } = useForm({ name: "" });
    const active = categories.filter((category) => category.status === "ACTIVE");
    const archived = categories.filter((category) => category.status === "ARCHIVED");

    const create = (event) => {
        event.preventDefault();
        post("/admin/categories", { onSuccess: () => reset() });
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
                            placeholder="New category name"
                            value={data.name}
                            onChange={(event) => setData("name", event.target.value)}
                            className="rounded-none border-input bg-background"
                        />
                        <Button disabled={processing} className="shrink-0 rounded-none font-mono text-xs">
                            <Plus data-icon="inline-start" aria-hidden="true" /> Add Category
                        </Button>
                    </form>
                    {error && <p role="alert" className="mt-2 text-sm text-destructive">{error}</p>}
                </section>
                <section className="space-y-8 p-4 sm:p-6">
                    <CategoryTable
                        title="Active Categories"
                        categories={active}
                        onArchive={(id) => router.post(`/admin/categories/${id}/archive`)}
                    />
                    <CategoryTable title="Archived Categories" categories={archived} archived />
                </section>
            </AdminLayout>
        </>
    );
}

function CategoryTable({ title, categories, archived = false, onArchive }) {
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
                                    {!archived && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => onArchive(category.id)}
                                            className="rounded-none font-mono text-xs"
                                        >
                                            <Archive data-icon="inline-start" aria-hidden="true" /> Archive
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
