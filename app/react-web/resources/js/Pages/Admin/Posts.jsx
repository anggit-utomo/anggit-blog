import { Head, Link } from "@inertiajs/react";
import { useMemo, useState } from "react";
import { Plus } from "@phosphor-icons/react";
import { AdminLayout, AdminPageHeader } from "@/components/admin/admin-layout";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { NativeSelect, NativeSelectOption } from "@/components/ui/native-select";
import { AdminPostTable } from "@/components/admin/admin-post-table";

const filters = [
    { id: "all", label: "All" },
    { id: "published", label: "Published" },
    { id: "draft", label: "Draft" },
    { id: "scheduled", label: "Scheduled", disabled: true },
    { id: "trash", label: "Trash", disabled: true },
];

export default function Posts({ posts = [] }) {
    const [filter, setFilter] = useState("all");
    const [search, setSearch] = useState("");
    const [category, setCategory] = useState("all");

    const categories = useMemo(
        () => [...new Set(posts.flatMap((post) => post.categories ?? []))].sort(),
        [posts],
    );
    const visiblePosts = useMemo(() => {
        const query = search.trim().toLowerCase();

        return posts.filter((post) => {
            const statusMatches = filter === "all"
                || (filter === "published" && post.status === "PUBLISHED")
                || (filter === "draft" && post.status === "DRAFT");
            const searchMatches = query === ""
                || post.title.toLowerCase().includes(query)
                || post.slug.toLowerCase().includes(query);
            const categoryMatches = category === "all" || (post.categories ?? []).includes(category);

            return statusMatches && searchMatches && categoryMatches;
        });
    }, [category, filter, posts, search]);

    return (
        <>
            <Head title="Posts & Trash · Admin" />
            <AdminLayout activeItem="posts" breadcrumb="Posts">
                <AdminPageHeader
                    title="Posts & Trash"
                    description="Create, edit, and organize your blog posts."
                    actions={
                        <Button
                            render={<Link href="/admin/posts/create" />}
                            className="rounded-none font-mono text-xs"
                        >
                            <Plus data-icon="inline-start" aria-hidden="true" />
                            Create Post
                        </Button>
                    }
                />
                <section className="flex flex-col gap-4 border-b p-4 sm:p-6">
                    <nav aria-label="Post status filters" className="flex flex-wrap gap-2">
                        {filters.map(({ id, label, disabled }) => (
                            <Button
                                key={id}
                                type="button"
                                variant={filter === id ? "default" : "outline"}
                                className="rounded-none font-mono text-xs"
                                disabled={disabled}
                                aria-pressed={!disabled && filter === id}
                                onClick={() => !disabled && setFilter(id)}
                            >
                                {label}
                                {disabled && <span className="ml-1 text-[9px]">SOON</span>}
                            </Button>
                        ))}
                    </nav>
                    <div className="grid gap-3 sm:grid-cols-[minmax(16rem,1fr)_minmax(12rem,0.4fr)]">
                        <Input
                            type="search"
                            aria-label="Search posts by title or slug"
                            placeholder="Search title or slug…"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            className="rounded-none"
                        />
                        <NativeSelect
                            aria-label="Filter posts by category"
                            value={category}
                            onChange={(event) => setCategory(event.target.value)}
                            className="w-full font-mono text-xs"
                        >
                            <NativeSelectOption value="all">All categories</NativeSelectOption>
                            {categories.map((item) => (
                                <NativeSelectOption key={item} value={item}>{item}</NativeSelectOption>
                            ))}
                        </NativeSelect>
                    </div>
                </section>
                <section className="p-4 sm:p-6">
                    <AdminPostTable
                        posts={visiblePosts}
                        emptyMessage={posts.length
                            ? "No posts match these filters."
                            : "No posts yet. Create your first post to get started."}
                    />
                </section>
            </AdminLayout>
        </>
    );
}
