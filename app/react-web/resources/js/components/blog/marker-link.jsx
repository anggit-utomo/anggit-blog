import { cn } from "@/lib/utils";

export function MarkerLink({
    href,
    children,
    icon: Icon,
    iconClassName,
    iconPosition = "end",
    markerStyle = "stroke",
    markerColor,
    className,
    active,
    target,
    rel,
}) {
    const isWaveMarker = markerStyle === "wave";
    const isHighlightMarker = markerStyle === "highlight";

    return (
        <a
            href={href}
            aria-current={active ? "page" : undefined}
            target={target}
            rel={rel}
            style={markerColor ? { "--marker-color": markerColor } : undefined}
            className={cn(
                isWaveMarker
                    ? cn(
                          "group relative max-w-full underline decoration-2 decoration-transparent decoration-wavy underline-offset-4 transition-[text-decoration-color] duration-200 ease-out hover:decoration-[var(--marker-color,var(--color-marker-highlight))] focus-visible:decoration-[var(--marker-color,var(--color-marker-highlight))] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring",
                          Icon && "inline-flex items-center gap-2",
                      )
                    : isHighlightMarker
                      ? "group relative inline-flex max-w-full items-center gap-2 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
                    : "group relative isolate inline-flex max-w-full items-center gap-2 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring before:pointer-events-none before:absolute before:inset-x-[-3px] before:bottom-0 before:z-0 before:h-[0.8em] before:origin-left before:rotate-[-1.5deg] before:scale-x-0 before:bg-[var(--marker-color,var(--color-marker-highlight))] before:transition-transform before:duration-200 before:ease-out hover:before:scale-x-100 focus-visible:before:scale-x-100 aria-[current=page]:before:scale-x-100",
                className,
            )}
        >
            {Icon && iconPosition === "start" && (
                <span
                    className={cn(
                        isWaveMarker &&
                            "underline decoration-2 decoration-transparent decoration-wavy underline-offset-4 transition-[text-decoration-color] duration-200 ease-out group-hover:decoration-[var(--marker-color,var(--color-marker-highlight))] group-focus-visible:decoration-[var(--marker-color,var(--color-marker-highlight))]",
                    )}
                >
                    <Icon
                        aria-hidden="true"
                        className={cn("relative z-10", iconClassName)}
                    />
                </span>
            )}
            <span
                className={cn(
                    isHighlightMarker
                        ? "relative isolate inline-flex items-center before:pointer-events-none before:absolute before:inset-x-[-3px] before:bottom-0 before:z-0 before:h-[0.8em] before:origin-left before:rotate-[-1.5deg] before:scale-x-0 before:bg-marker-highlight before:transition-transform before:duration-200 before:ease-out group-hover:before:scale-x-100 group-focus-visible:before:scale-x-100"
                        : !isWaveMarker && "relative z-10 min-w-0",
                )}
            >
                {isHighlightMarker ? (
                    <span className="relative z-10">{children}</span>
                ) : (
                    children
                )}
            </span>
            {Icon && iconPosition === "end" && (
                <span
                    className={cn(
                        isWaveMarker &&
                            "underline decoration-2 decoration-transparent decoration-wavy underline-offset-4 transition-[text-decoration-color] duration-200 ease-out group-hover:decoration-marker-highlight group-focus-visible:decoration-marker-highlight",
                    )}
                >
                    <Icon
                        aria-hidden="true"
                        className={cn("relative z-10", iconClassName)}
                    />
                </span>
            )}
        </a>
    );
}
