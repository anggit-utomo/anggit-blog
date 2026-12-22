import { ArrowLeftIcon } from "@phosphor-icons/react";
import { MarkerLink } from "@/components/blog/marker-link";

export function BackTextLink({ href, children, className = "" }) {
    return (
        <MarkerLink
            href={href}
            className={`w-fit font-mono text-xs text-muted-foreground ${className}`}
            icon={ArrowLeftIcon}
            iconClassName="transition-transform duration-200 group-hover:-translate-x-1 group-focus-visible:-translate-x-1"
            iconPosition="start"
        >
            {children}
        </MarkerLink>
    );
}
