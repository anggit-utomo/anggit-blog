import { ArrowRightIcon } from "@phosphor-icons/react";
import { MarkerLink } from "@/components/blog/marker-link";

export function AdminActionLink({ href, children, className = "" }) {
    return (
        <MarkerLink
            href={href}
            icon={ArrowRightIcon}
            iconClassName="transition-transform duration-200 group-hover:translate-x-1 group-focus-visible:translate-x-1"
            className={`w-fit font-mono text-xs text-primary sm:text-sm ${className}`}
        >
            {children}
        </MarkerLink>
    );
}
