import { Button as ButtonPrimitive } from "@base-ui/react/button"
import { cva, type VariantProps } from "class-variance-authority"
import { cn } from "cn"

const buttonVariants = cva(
  "group/button inline-flex shrink-0 items-center justify-center rounded-none border text-sm font-medium whitespace-nowrap outline-none select-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-shibori disabled:pointer-events-none aria-invalid:border-destructive [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4",
  {
    variants: {
      variant: {
        default:
          "border-transparent bg-primary text-primary-foreground hover:bg-shibori-tua active:bg-tinta disabled:opacity-60",
        outline:
          "border-shibori bg-transparent text-shibori hover:bg-shibori-muda active:bg-garis disabled:opacity-60",
        secondary: "border-garis bg-shibori-muda text-badan",
        ghost:
          "border-transparent text-shibori hover:bg-shibori-muda active:bg-garis",
        destructive:
          "border-transparent bg-destructive text-white hover:bg-red-900 disabled:opacity-60",
        link: "border-transparent text-primary underline underline-offset-4 hover:text-shibori-tua",
        inverse:
          "border-transparent bg-white text-shibori-tua hover:bg-shibori-muda active:bg-garis focus-visible:outline-white",
        inverseOutline:
          "border-white/60 bg-transparent text-white hover:bg-white/10 active:bg-white/20 focus-visible:outline-white",
      },
      size: {
        default: "min-h-11 gap-2 px-5",
        xs: "min-h-8 gap-1 px-2.5 text-xs [&_svg:not([class*='size-'])]:size-3",
        sm: "min-h-10 gap-1.5 px-4",
        lg: "min-h-12 gap-2 px-7 text-base",
        icon: "size-11",
        "icon-xs": "size-8 [&_svg:not([class*='size-'])]:size-3",
        "icon-sm": "size-10",
        "icon-lg": "size-12",
      },
    },
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  }
)

function Button({
  className,
  variant = "default",
  size = "default",
  ...props
}: ButtonPrimitive.Props & VariantProps<typeof buttonVariants>) {
  return (
    <ButtonPrimitive
      data-slot="button"
      className={cn(buttonVariants({ variant, size, className }))}
      {...props}
    />
  )
}

export { Button, buttonVariants }