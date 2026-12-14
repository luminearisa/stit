import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  // Static export hanya saat `npm run build:static` (deploy ke hosting statis/cPanel).
  ...(process.env.NEXT_STATIC_EXPORT === '1' ? { output: 'export' as const } : {}),
  trailingSlash: true,
  images: {
    unoptimized: true,
    remotePatterns: [
      {
        protocol: 'https',
        hostname: 'alwafi.ac.id',
      },
      {
        protocol: 'https',
        hostname: 'images.unsplash.com',
      },
      {
        protocol: 'https',
        hostname: 'pbs.twimg.com',
      },
    ],
  },
};

export default nextConfig;
