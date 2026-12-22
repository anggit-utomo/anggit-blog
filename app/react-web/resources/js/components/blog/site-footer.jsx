import { ArrowUpRightIcon, EnvelopeSimpleIcon } from "@phosphor-icons/react";
import { MarkerLink } from "@/components/blog/marker-link";
import { Button } from "@/components/ui/button";
import { Field, FieldLabel } from "@/components/ui/field";
import { Input } from "@/components/ui/input";

const socials = [
    ["Instagram", "https://instagram.com"],
    ["Twitter", "https://twitter.com"],
    ["Threads", "https://threads.net"],
    ["GitHub", "https://github.com"],
];

export function SiteFooter() {
    return (
        <>
            <footer id="contact" className="w-full border-b">
                <div className="mx-4 max-w-5xl border-x bg-white md:mx-auto">
                    <div className="grid grid-cols-1 divide-y md:grid-cols-12 md:divide-x md:divide-y-0">
                        <section className="flex flex-col justify-between gap-6 p-5 sm:p-6 md:col-span-5">
                            <div className="flex flex-col gap-2">
                                <span className="font-mono text-xs uppercase text-muted-foreground">
                                    Contact
                                </span>
                                <h2 className="text-2xl font-semibold tracking-tight">
                                    Get in touch
                                </h2>
                                <p className="max-w-prose text-muted-foreground">
                                    Open to engineering conversations, self-hosting notes, and backend
                                    architecture work.
                                </p>
                            </div>
                            <MarkerLink
                                href="mailto:anggit@utomo.dev"
                                markerStyle="wave"
                                className="w-fit font-mono text-sm text-primary"
                                icon={EnvelopeSimpleIcon}
                                iconPosition="start"
                            >
                                anggit@utomo.dev
                            </MarkerLink>
                        </section>
                        <div className="grid grid-cols-2 divide-x divide-y md:col-span-7">
                            {socials.map(([label, href]) => (
                                <MarkerLink
                                    key={label}
                                    href={href}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    markerStyle="highlight"
                                    className="w-full justify-between gap-3 bg-white p-5 font-mono text-sm transition-colors hover:bg-muted sm:p-6 sm:text-base"
                                    icon={ArrowUpRightIcon}
                                    iconClassName="text-muted-foreground transition-transform duration-200 ease-out group-hover:-translate-y-1 group-focus-visible:-translate-y-1"
                                >
                                    {label}
                                </MarkerLink>
                            ))}
                        </div>
                    </div>
                </div>
            </footer>
            <section className="w-full border-b bg-newsletter-surface">
                <div className="mx-4 max-w-5xl border-x bg-newsletter-surface px-4 py-10 md:mx-auto sm:px-6">
                    <div className="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                        <div className="flex max-w-md flex-col gap-2">
                            <span className="font-mono text-xs uppercase text-muted-foreground">
                                Newsletter
                            </span>
                            <h2 className="text-2xl font-semibold tracking-tight">
                                Subscribe to new posts
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Monthly notes on JavaScript, PHP, Docker, and Kubernetes. No spam.
                            </p>
                        </div>
                        <div className="flex w-full flex-col gap-3 sm:flex-row md:max-w-md">
                            <Field className="flex-1">
                                <FieldLabel htmlFor="newsletter-email">Email address</FieldLabel>
                                <Input
                                    id="newsletter-email"
                                    type="email"
                                    placeholder="you@domain.com"
                                />
                            </Field>
                            <Button type="button" className="sm:self-end">
                                Subscribe
                            </Button>
                        </div>
                    </div>
                </div>
            </section>
        </>
    );
}
