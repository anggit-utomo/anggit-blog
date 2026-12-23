import { ArrowUpRightIcon, EnvelopeSimpleIcon } from "@phosphor-icons/react";
import { useForm, usePage } from "@inertiajs/react";
import { useState } from "react";
import { MarkerLink } from "@/components/blog/marker-link";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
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
    const form = useForm({ email: "", consent: false });
    const [submitted, setSubmitted] = useState(false);
    const [confirmOpen, setConfirmOpen] = useState(false);
    const newsletterResult = new URLSearchParams(usePage().url.split("?")[1] ?? "").get("newsletter");
    const submitNewsletter = (event) => {
        event.preventDefault();
        if (form.processing) return;
        setConfirmOpen(true);
    };
    const confirmSubscription = () => {
        if (form.processing) return;
        form.transform((data) => ({ ...data, consent: true }));
        form.post("/newsletter/subscribe", { onSuccess: () => setSubmitted(true) });
    };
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
                        <form onSubmit={submitNewsletter} className="flex w-full flex-col gap-3 sm:flex-row md:max-w-md">
                            <Field className="flex-1">
                                <FieldLabel htmlFor="newsletter-email">Email address</FieldLabel>
                                <Input
                                    id="newsletter-email"
                                    type="email"
                                    required
                                    maxLength={254}
                                    disabled={form.processing}
                                    placeholder="you@domain.com"
                                    value={form.data.email}
                                    onChange={(event) => form.setData("email", event.target.value)}
                                />
                            </Field>
                            <Button type="submit" disabled={form.processing} className="sm:self-end">
                                {form.processing ? "Sending…" : "Subscribe"}
                            </Button>
                            <p role="status" className="text-xs text-muted-foreground sm:absolute sm:mt-20">
                                {submitted || newsletterResult === "check-email" ? "Check your inbox to confirm your subscription." :
                                    newsletterResult === "confirmed" ? "Subscription confirmed. Welcome!" :
                                        newsletterResult === "unsubscribed" ? "You have been unsubscribed." :
                                            newsletterResult ? "That link or email could not be processed." : "We’ll email you a confirmation link first."}
                            </p>
                        </form>
                        <ConfirmDialog
                            open={confirmOpen}
                            onOpenChange={setConfirmOpen}
                            title="Confirm newsletter subscription?"
                            description={`Subscribe ${form.data.email || "this email address"} to receive emails about new posts. We’ll send a confirmation link, and you can unsubscribe at any time.`}
                            confirmLabel="Yes, subscribe"
                            disabled={form.processing}
                            onConfirm={confirmSubscription}
                        />
                    </div>
                </div>
            </section>
        </>
    );
}
