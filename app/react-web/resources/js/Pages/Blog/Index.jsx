import { useMemo, useState } from "react";
import { MagnifyingGlassIcon } from "@phosphor-icons/react";
import { ArticleList } from "@/components/blog/article-row";
import { SiteLayout } from "@/components/blog/site-layout";
import { Empty, EmptyDescription, EmptyHeader, EmptyTitle } from "@/components/ui/empty";
import { Field, FieldLabel } from "@/components/ui/field";
import { InputGroup, InputGroupAddon, InputGroupInput } from "@/components/ui/input-group";
import { MarkerFilterGroup } from "@/components/blog/marker-filter-group";
import {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
} from "@/components/ui/pagination";

function buildPageItems(currentPage, totalPages) {
    if (totalPages <= 7) {
        return Array.from({ length: totalPages }, (_, index) => index + 1);
    }

    const pages = new Set([1, totalPages, currentPage - 1, currentPage, currentPage + 1]);
    const sorted = [...pages]
        .filter((page) => page >= 1 && page <= totalPages)
        .sort((a, b) => a - b);

    const items = [];
    for (let i = 0; i < sorted.length; i += 1) {
        const page = sorted[i];
        const previous = sorted[i - 1];
        if (previous !== undefined && page - previous > 1) {
            items.push(`ellipsis-${previous}-${page}`);
        }
        items.push(page);
    }

    return items;
}

export default function BlogIndexPage({ posts = [], pagination = null }) {
    const [query, setQuery] = useState("");
    const [selectedCategories, setSelectedCategories] = useState([]);
    const categories = useMemo(
        () => [...new Set(posts.flatMap((post) => post.categories?.length ? post.categories : [post.category]).filter(Boolean))].sort(),
        [posts],
    );
    const filteredPosts = useMemo(() => {
        const normalizedQuery = query.trim().toLocaleLowerCase();

        return posts.filter((post) => {
            const matchesCategory =
                selectedCategories.length === 0 ||
                (post.categories?.length ? post.categories : [post.category])
                    .some((category) => selectedCategories.includes(category));
            const matchesQuery =
                normalizedQuery === "" ||
                `${post.title} ${post.category} ${post.summary}`
                    .toLocaleLowerCase()
                    .includes(normalizedQuery);

            return matchesCategory && matchesQuery;
        });
    }, [posts, query, selectedCategories]);

    const currentPage = pagination?.page ?? 1;
    const totalPages = pagination?.totalPages ?? 1;
    const showPagination = pagination !== null && totalPages > 1;
    const pageItems = showPagination ? buildPageItems(currentPage, totalPages) : [];

    return (
        <SiteLayout active="Blog">
            <section className="w-full border-b">
                <div className="mx-4 max-w-5xl border-x bg-white px-4 py-10 md:mx-auto sm:px-6 md:py-14">
                    <div className="flex flex-col gap-6">
                        <div className="flex max-w-3xl flex-col gap-3">
                            <p className="font-mono text-xs uppercase text-muted-foreground">
                                Writing and field notes
                            </p>
                            <h1 className="text-balance text-3xl font-semibold tracking-tight sm:text-4xl">
                                All articles
                            </h1>
                            <p className="max-w-prose text-muted-foreground">
                                Notes on JavaScript, PHP, Laravel, self-hosting infrastructure with
                                Docker, and learning Kubernetes.
                            </p>
                        </div>
                        <div className="flex flex-col gap-4 pt-2 md:flex-row md:items-end md:justify-between">
                            <Field className="w-full md:max-w-sm">
                                <FieldLabel htmlFor="article-search">Search articles</FieldLabel>
                                <InputGroup>
                                    <InputGroupAddon>
                                        <MagnifyingGlassIcon aria-hidden="true" />
                                    </InputGroupAddon>
                                    <InputGroupInput
                                        id="article-search"
                                        type="search"
                                        value={query}
                                        onChange={(event) => setQuery(event.target.value)}
                                        placeholder="Filter by title or topic..."
                                    />
                                </InputGroup>
                            </Field>
                            <MarkerFilterGroup
                                ariaLabel="Filter by topic"
                                items={categories.map((topic) => ({ value: topic, label: topic }))}
                                selectedValues={selectedCategories}
                                onChange={setSelectedCategories}
                            />
                        </div>
                    </div>
                </div>
            </section>
            <section className="w-full border-b">
                <div className="mx-4 max-w-5xl border-x bg-white md:mx-auto">
                    {filteredPosts.length > 0 ? (
                        <ArticleList posts={filteredPosts} />
                    ) : (
                        <Empty className="border-0 py-14">
                            <EmptyHeader>
                                <EmptyTitle>No articles found</EmptyTitle>
                                <EmptyDescription>
                                    Try a different search or topic.
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    )}
                    {showPagination && (
                        <div className="flex flex-col items-center gap-3 border-t px-4 py-6 sm:flex-row sm:justify-between sm:px-6">
                            <p className="font-mono text-xs tabular-nums text-muted-foreground">
                                Page {currentPage} of {totalPages}
                                {typeof pagination.total === "number"
                                    ? ` · ${pagination.total} articles`
                                    : ""}
                            </p>
                            <Pagination className="mx-0 w-auto">
                                <PaginationContent>
                                    {pagination.hasPrevious && (
                                        <PaginationItem>
                                            <PaginationPrevious
                                                href={
                                                    currentPage - 1 <= 1
                                                        ? "/blog"
                                                        : `/blog?page=${currentPage - 1}`
                                                }
                                            />
                                        </PaginationItem>
                                    )}
                                    {pageItems.map((item) =>
                                        typeof item === "string" ? (
                                            <PaginationItem key={item}>
                                                <PaginationEllipsis />
                                            </PaginationItem>
                                        ) : (
                                            <PaginationItem key={item}>
                                                <PaginationLink
                                                    href={item === 1 ? "/blog" : `/blog?page=${item}`}
                                                    isActive={item === currentPage}
                                                >
                                                    {item}
                                                </PaginationLink>
                                            </PaginationItem>
                                        ),
                                    )}
                                    {pagination.hasNext && (
                                        <PaginationItem>
                                            <PaginationNext href={`/blog?page=${currentPage + 1}`} />
                                        </PaginationItem>
                                    )}
                                </PaginationContent>
                            </Pagination>
                        </div>
                    )}
                </div>
            </section>
        </SiteLayout>
    );
}
