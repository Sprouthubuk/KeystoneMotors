import type { APIRoute } from 'astro';
import { siteBase } from '../lib/api';
export const GET: APIRoute = ({ site, url }) =>
  new Response(`User-agent: *\nAllow: /\nDisallow: /500\n\nSitemap: ${new URL('/sitemap.xml', siteBase(site, url)).href}\n`, { headers: { 'Content-Type': 'text/plain' } });
