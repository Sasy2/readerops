import type { Metadata, Viewport } from "next";
import { IBM_Plex_Mono, IBM_Plex_Sans } from "next/font/google";
import { ToastProvider } from "@readerops/ui/Toast";
import "./globals.css";

const ibmPlexSans = IBM_Plex_Sans({
  variable: "--font-ibm-plex-sans",
  subsets: ["latin"],
  weight: ["400", "500", "600", "700"],
  display: "swap",
});

const ibmPlexMono = IBM_Plex_Mono({
  variable: "--font-ibm-plex-mono",
  subsets: ["latin"],
  weight: ["400", "500", "600"],
  display: "swap",
});

export const metadata: Metadata = {
  title: "ReaderOps admin",
  description:
    "Manage distributors, stock, the screening protocol and payouts for ReaderOps.",
};

export const viewport: Viewport = {
  themeColor: "#f6f8fa", // --color-canvas
  width: "device-width",
  initialScale: 1,
};

/**
 * Root layout of the admin app (#161): a desktop website, so no manifest, no service worker
 * and no install prompt. Wires the shared typography tokens and base surface styles.
 */
export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html
      lang="en"
      className={`${ibmPlexSans.variable} ${ibmPlexMono.variable} h-full antialiased`}
    >
      <body className="flex min-h-full flex-col color-wash font-sans text-ink">
        {/* Every page can show toasts, including the one API error toast (#65). */}
        <ToastProvider>{children}</ToastProvider>
      </body>
    </html>
  );
}
