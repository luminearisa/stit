import type { MetadataRoute } from 'next';

// Wajib untuk output: "export" (static export).
export const dynamic = 'force-static';

// Domain kanonik situs. Bisa dioverride saat build lewat NEXT_PUBLIC_SITE_URL.
const BASE_URL = (process.env.NEXT_PUBLIC_SITE_URL || 'https://alwafi.ac.id').replace(/\/+$/, '');

type Route = {
  path: string;
  changeFrequency: MetadataRoute.Sitemap[number]['changeFrequency'];
  priority: number;
};

export default function sitemap(): MetadataRoute.Sitemap {
  const routes: Route[] = [
    { path: '/', changeFrequency: 'weekly', priority: 1 },
    { path: '/profil/', changeFrequency: 'monthly', priority: 0.8 },
    { path: '/sejarah/', changeFrequency: 'monthly', priority: 0.7 },
    { path: '/visi-misi/', changeFrequency: 'monthly', priority: 0.7 },
    { path: '/akreditasi/', changeFrequency: 'monthly', priority: 0.7 },
    { path: '/masjid/', changeFrequency: 'monthly', priority: 0.6 },
    { path: '/repository/', changeFrequency: 'monthly', priority: 0.6 },
    { path: '/event/', changeFrequency: 'daily', priority: 0.9 },
  ];

  return routes.map(({ path, changeFrequency, priority }) => ({
    url: `${BASE_URL}${path}`,
    changeFrequency,
    priority,
  }));
}
