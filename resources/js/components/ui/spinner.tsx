import { Loader2Icon } from "lucide-react"

import { cn } from "@/lib/utils"

/**
 * Loading indicator. Decorative by default: inside a button the button's own
 * text and busy state say what is happening. When it stands alone, pass a
 * translated `label`; it is then announced as a status.
 */
function Spinner({
  className,
  label,
  ...props
}: React.ComponentProps<"svg"> & { label?: string }) {
  const a11y = label
    ? { role: "status", "aria-label": label }
    : { "aria-hidden": true as const }

  return (
    <Loader2Icon
      {...a11y}
      className={cn("size-4 animate-spin", className)}
      {...props}
    />
  )
}

export { Spinner }
