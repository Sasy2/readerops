import type { Metadata, Viewport } from "next";
import { IBM_Plex_Mono, IBM_Plex_Sans } from "next/font/google";
import { ServiceWorker } from "@/components/ServiceWorker";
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
  title: "ReaderOps",
  description:
    "Near vision screening and distribution management for ready-made reading glasses.",
  // iPhone "Add to Home Screen": open as an app, with our icon and name (D-02).
  appleWebApp: { capable: true, title: "ReaderOps", statusBarStyle: "default" },
  icons: { apple: "/icons/apple-touch-icon.png", icon: "/icons/icon.svg" },
};

export const viewport: Viewport = {
  themeColor: "#f3f8f8", // --color-canvas
  width: "device-width",
  initialScale: 1,
  // Draw under the notch and home bar; screens pad with the safe-area insets.
  viewportFit: "cover",
};

/**
 * Root layout of the distributor app (#161): the installable PWA. Wires the shared typography
 * tokens, base surface styles and the offline service worker.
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
        <ServiceWorker />
      </body>
    </html>
  );
}
