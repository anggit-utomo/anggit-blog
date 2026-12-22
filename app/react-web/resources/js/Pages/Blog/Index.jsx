import { useMemo, useState } from "react";
import { MagnifyingGlassIcon } from "@phosphor-icons/react";
import { ArticleList } from "@/components/blog/article-row";
import { SiteLayout } from "@/components/blog/site-layout";
import { Empty, EmptyDescription, EmptyHeader, EmptyTitle } from "@/components/ui/empty";
import { Field, FieldLabel } from "@/components/ui/field";
import { InputGroup, InputGroupAddon, InputGroupInput } from "@/components/ui/input-group";

export default function BlogIndexPage({ posts = [] }) {
    const [query, setQuery] = useState("");
    const [selectedCategories, setSelectedCategories] = useState([]);
    const categories = useMemo(
        () => [...new Set(posts.map((post) => post.category).filter(Boolean))].sort(),
        [posts],
    );
    const filteredPosts = useMemo(() => {
        const normalizedQuery = query.trim().toLocaleLowerCase();

        return posts.filter((post) => {
            const matchesCategory =
                selectedCategories.length === 0 || selectedCategories.includes(post.category);
            const matchesQuery =
                normalizedQuery === "" ||
                `${post.title} ${post.category} ${post.summary}`
                    .toLocaleLowerCase()
                    .includes(normalizedQuery);

            return matchesCategory && matchesQuery;
        });
    }, [posts, query, selectedCategories]);

    function toggleCategory(topic) {
        setSelectedCategories((current) =>
            current.includes(topic)
                ? current.filter((category) => category !== topic)
                : [...current, topic],
        );
    }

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
                            <div
                                role="group"
                                aria-label="Filter by topic"
                                className="flex flex-wrap items-center gap-2"
                            >
                                <button
                                    type="button"
                                    aria-pressed={selectedCategories.length === 0}
                                    onClick={() => setSelectedCategories([])}
                                    className="group inline-flex min-h-9 items-center px-2 font-sans text-sm text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                                >
                                    <span
                                        className={`relative isolate inline-block before:pointer-events-none before:absolute before:inset-x-[-3px] before:bottom-0 before:z-0 before:h-[0.8em] before:origin-left before:rotate-[-1.5deg] before:bg-marker-highlight before:transition-transform before:duration-200 group-hover:before:scale-x-100 group-focus-visible:before:scale-x-100 ${
                                            selectedCategories.length === 0
                                                ? "before:scale-x-100"
                                                : "before:scale-x-0"
                                        }`}
                                    >
                                        <span className="relative z-10">All</span>
                                    </span>
                                </button>
                                {categories.map((topic) => (
                                    <button
                                        type="button"
                                        key={topic}
                                        aria-pressed={selectedCategories.includes(topic)}
                                        onClick={() => toggleCategory(topic)}
                                        className="group inline-flex min-h-9 items-center px-2 font-sans text-sm text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                                    >
                                        <span
                                            className={`relative isolate inline-block before:pointer-events-none before:absolute before:inset-x-[-3px] before:bottom-0 before:z-0 before:h-[0.8em] before:origin-left before:rotate-[-1.5deg] before:bg-marker-highlight before:transition-transform before:duration-200 group-hover:before:scale-x-100 group-focus-visible:before:scale-x-100 ${
                                                selectedCategories.includes(topic)
                                                    ? "before:scale-x-100"
                                                    : "before:scale-x-0"
                                            }`}
                                        >
                                            <span className="relative z-10">{topic}</span>
                                        </span>
                                    </button>
                                ))}
                            </div>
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
                </div>
            </section>
        </SiteLayout>
    );
}
