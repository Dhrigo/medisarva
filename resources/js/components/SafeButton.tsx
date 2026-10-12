import React, { useState } from 'react';
import { Button, ButtonProps } from '@/components/ui/button';
import { Loader2 } from 'lucide-react';
import { cn } from '@/lib/utils';

interface SafeButtonProps extends ButtonProps {
    onClick?: (e: React.MouseEvent<HTMLButtonElement>) => Promise<any> | void;
    isLoading?: boolean; // Allow manual override of loading state
}

const SafeButton = React.forwardRef<HTMLButtonElement, SafeButtonProps>(
    ({ children, onClick, isLoading: externalLoading, className, disabled, ...props }, ref) => {
        const [internalLoading, setInternalLoading] = useState(false);

        const handleClick = async (e: React.MouseEvent<HTMLButtonElement>) => {
            if (onClick) {
                // If the click handler returns a promise, verify loading state
                const result = onClick(e);

                if (result instanceof Promise) {
                    setInternalLoading(true);
                    try {
                        await result;
                    } finally {
                        // Ensure state is unmounted safe or use simple state set
                        setInternalLoading(false);
                    }
                }
            }
        };

        const isLoading = externalLoading || internalLoading;

        return (
            <Button
                ref={ref}
                onClick={handleClick}
                disabled={disabled || isLoading}
                className={cn('relative', className)}
                {...props}
            >
                {isLoading && (
                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                )}
                {children}
            </Button>
        );
    }
);

SafeButton.displayName = "SafeButton";

export { SafeButton };
