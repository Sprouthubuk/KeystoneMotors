import type { APIRoute } from 'astro';
import { getCars, siteBase } from '../lib/api';

export const GET: APIRoute = async ({ site, url }) => {
  const base = siteBase(site, url);
  const pages = ['/', '/showroom', '/sell-your-car', '/warranty', '/about', '/contact'];
  const { data } = await getCars({ per_page: 60 });
  const urls = [
    ...pages.map((p) => `<url><loc>${new URL(p, base).href}</loc></url>`),
    ...data.map((c) => `<url><loc>${new URL(`/showroom/${c.slug}`, base).href}</loc></url>`),
  ];
  return new Response(`<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">${urls.join('')}</urlset>`, {
    headers: { 'Content-Type': 'application/xml', 'Cache-Control': 'public, max-age=600' },
  });
};
