#!/usr/bin/env node
/**
 * Generates a seamless, dense chat doodle SVG for DRVN.STORE.
 * Usage: node scripts/generate-chat-doodle.mjs
 * Output: public/images/chat-doodle.svg
 */
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const OUT = path.join(__dirname, '..', 'public', 'images', 'chat-doodle.svg');

const TILE = 600;
const SEED = 20260408; // change for a different layout
const STROKE = '#ffffff';
const STROKE_OPACITY = 0.09;
const STROKE_WIDTH = 1.6; // consistent visual stroke (not scaled)
const GAP = 5; // px gap between icons
const MAX_EMPTY = 20; // no empty area larger than this

// --- seeded RNG (mulberry32) ---
function mulberry32(a){return function(){var t=a+=0x6D2B79F5;t=Math.imul(t^t>>>15,t|1);t^=t+Math.imul(t^t>>>7,t|61);return ((t^t>>>14)>>>0)/4294967296;}}
const rand = mulberry32(SEED);
const rrand = (a,b)=>a + rand()*(b-a);
const rint = (a,b)=>Math.floor(rrand(a,b+1));
const pick = (arr)=>arr[Math.floor(rand()*arr.length)];
const shuffle = (arr)=>{for(let i=arr.length-1;i>0;i--){const j=Math.floor(rand()*(i+1));[arr[i],arr[j]]=[arr[j],arr[i]];}return arr;};

// --- icon data (Tabler Icons outline, 24x24 viewBox) ---
const ICONS = [{"name": "shirt", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M15 4l6 2v5h-3v8a1 1 0 0 1 -1 1h-10a1 1 0 0 1 -1 -1v-8h-3v-5l6 -2a3 3 0 0 0 6 0\" />"}, {"name": "shirt-sport", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M15 4l6 2v5h-3v8a1 1 0 0 1 -1 1h-10a1 1 0 0 1 -1 -1v-8h-3v-5l6 -2a3 3 0 0 0 6 0\" />\n  <path d=\"M10.5 11h2.5l-1.5 5\" />"}, {"name": "jacket", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M16 3l-4 5l-4 -5\" />\n  <path d=\"M12 19a2 2 0 0 1 -2 2h-4a2 2 0 0 1 -2 -2v-8.172a2 2 0 0 1 .586 -1.414l.828 -.828a2 2 0 0 0 .586 -1.414v-2.172a2 2 0 0 1 2 -2h8a2 2 0 0 1 2 2v2.172a2 2 0 0 0 .586 1.414l.828 .828a2 2 0 0 1 .586 1.414v8.172a2 2 0 0 1 -2 2h-4a2 2 0 0 1 -2 -2z\" />\n  <path d=\"M20 13h-3a1 1 0 0 0 -1 1v2a1 1 0 0 0 1 1h3\" />\n  <path d=\"M4 17h3a1 1 0 0 0 1 -1v-2a1 1 0 0 0 -1 -1h-3\" />\n  <path d=\"M12 19v-11\" />"}, {"name": "shoe", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M4 6h5.426a1 1 0 0 1 .863 .496l1.064 1.823a3 3 0 0 0 1.896 1.407l4.677 1.114a4 4 0 0 1 3.074 3.89v2.27a1 1 0 0 1 -1 1h-16a1 1 0 0 1 -1 -1v-10a1 1 0 0 1 1 -1z\" />\n  <path d=\"M14 13l1 -2\" />\n  <path d=\"M8 18v-1a4 4 0 0 0 -4 -4h-1\" />\n  <path d=\"M10 12l1.5 -3\" />"}, {"name": "sock", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M13 3v6l4.798 5.142a4 4 0 0 1 -5.441 5.86l-6.736 -6.41a2 2 0 0 1 -.621 -1.451v-9.141h8z\" />\n  <path d=\"M7.895 15.768c.708 -.721 1.105 -1.677 1.105 -2.768a4 4 0 0 0 -4 -4\" />"}, {"name": "flip-flops", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M18 4c2.21 0 4 1.682 4 3.758c0 .078 0 .156 -.008 .234l-.6 9.014c-.11 1.683 -1.596 3 -3.392 3s-3.28 -1.311 -3.392 -3l-.6 -9.014c-.138 -2.071 1.538 -3.855 3.743 -3.985a4.15 4.15 0 0 1 .25 -.007z\" />\n  <path d=\"M14.5 14c1 -3.333 2.167 -5 3.5 -5c1.333 0 2.5 1.667 3.5 5\" />\n  <path d=\"M18 16v1\" />\n  <path d=\"M6 4c2.21 0 4 1.682 4 3.758c0 .078 0 .156 -.008 .234l-.6 9.014c-.11 1.683 -1.596 3 -3.392 3s-3.28 -1.311 -3.392 -3l-.6 -9.014c-.138 -2.071 1.538 -3.855 3.742 -3.985c.084 0 .167 -.007 .25 -.007z\" />\n  <path d=\"M2.5 14c1 -3.333 2.167 -5 3.5 -5c1.333 0 2.5 1.667 3.5 5\" />\n  <path d=\"M6 16v1\" />"}, {"name": "hanger", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M14 6a2 2 0 1 0 -4 0c0 1.667 .67 3 2 4h-.008l7.971 4.428a2 2 0 0 1 1.029 1.749v.823a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-.823a2 2 0 0 1 1.029 -1.749l7.971 -4.428\" />"}, {"name": "hanger-2", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12 9l-7.971 4.428a2 2 0 0 0 -1.029 1.749v.823a2 2 0 0 0 2 2h1\" />\n  <path d=\"M18 18h1a2 2 0 0 0 2 -2v-.823a2 2 0 0 0 -1.029 -1.749l-7.971 -4.428c-1.457 -.81 -1.993 -2.333 -2 -4a2 2 0 1 1 4 0\" />\n  <path d=\"M6 16m0 2a2 2 0 0 1 2 -2h8a2 2 0 0 1 2 2v1a2 2 0 0 1 -2 2h-8a2 2 0 0 1 -2 -2z\" />"}, {"name": "tie", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12 22l4 -4l-2.5 -11l.993 -2.649a1 1 0 0 0 -.936 -1.351h-3.114a1 1 0 0 0 -.936 1.351l.993 2.649l-2.5 11l4 4z\" />\n  <path d=\"M10.5 7h3l5 5.5\" />"}, {"name": "eyeglass", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M8 4h-2l-3 10\" />\n  <path d=\"M16 4h2l3 10\" />\n  <path d=\"M10 16l4 0\" />\n  <path d=\"M21 16.5a3.5 3.5 0 0 1 -7 0v-2.5h7v2.5\" />\n  <path d=\"M10 16.5a3.5 3.5 0 0 1 -7 0v-2.5h7v2.5\" />"}, {"name": "sunglasses", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M8 4h-2l-3 10\" />\n  <path d=\"M16 4h2l3 10\" />\n  <path d=\"M10 16h4\" />\n  <path d=\"M21 16.5a3.5 3.5 0 0 1 -7 0v-2.5h7v2.5\" />\n  <path d=\"M10 16.5a3.5 3.5 0 0 1 -7 0v-2.5h7v2.5\" />\n  <path d=\"M4 14l4.5 4.5\" />\n  <path d=\"M15 14l4.5 4.5\" />"}, {"name": "clothes-rack", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12 5m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0\" />\n  <path d=\"M12 7v14\" />\n  <path d=\"M9 21h6\" />\n  <path d=\"M7.757 9.243a6 6 0 0 0 8.486 0\" />"}, {"name": "chef-hat", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12 3c1.918 0 3.52 1.35 3.91 3.151a4 4 0 0 1 2.09 7.723l0 7.126h-12v-7.126a4 4 0 1 1 2.092 -7.723a4 4 0 0 1 3.908 -3.151z\" />\n  <path d=\"M6.161 17.009l11.839 -.009\" />"}, {"name": "shopping-bag", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M6.331 8h11.339a2 2 0 0 1 1.977 2.304l-1.255 8.152a3 3 0 0 1 -2.966 2.544h-6.852a3 3 0 0 1 -2.965 -2.544l-1.255 -8.152a2 2 0 0 1 1.977 -2.304z\" />\n  <path d=\"M9 11v-5a3 3 0 0 1 6 0v5\" />"}, {"name": "shopping-cart", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M6 19m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0\" />\n  <path d=\"M17 19m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0\" />\n  <path d=\"M17 17h-11v-14h-2\" />\n  <path d=\"M6 5l14 1l-1 7h-13\" />"}, {"name": "basket", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M10 14a2 2 0 1 0 4 0a2 2 0 0 0 -4 0\" />\n  <path d=\"M5.001 8h13.999a2 2 0 0 1 1.977 2.304l-1.255 7.152a3 3 0 0 1 -2.966 2.544h-9.512a3 3 0 0 1 -2.965 -2.544l-1.255 -7.152a2 2 0 0 1 1.977 -2.304z\" />\n  <path d=\"M17 10l-2 -6\" />\n  <path d=\"M7 10l2 -6\" />"}, {"name": "package", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12 3l8 4.5l0 9l-8 4.5l-8 -4.5l0 -9l8 -4.5\" />\n  <path d=\"M12 12l8 -4.5\" />\n  <path d=\"M12 12l0 9\" />\n  <path d=\"M12 12l-8 -4.5\" />\n  <path d=\"M16 5.25l-8 4.5\" />"}, {"name": "packages", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M7 16.5l-5 -3l5 -3l5 3v5.5l-5 3z\" />\n  <path d=\"M2 13.5v5.5l5 3\" />\n  <path d=\"M7 16.545l5 -3.03\" />\n  <path d=\"M17 16.5l-5 -3l5 -3l5 3v5.5l-5 3z\" />\n  <path d=\"M12 19l5 3\" />\n  <path d=\"M17 16.5l5 -3\" />\n  <path d=\"M12 13.5v-5.5l-5 -3l5 -3l5 3v5.5\" />\n  <path d=\"M7 5.03v5.455\" />\n  <path d=\"M12 8l5 -3\" />"}, {"name": "truck-delivery", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M7 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0\" />\n  <path d=\"M17 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0\" />\n  <path d=\"M5 17h-2v-4m-1 -8h11v12m-4 0h6m4 0h2v-6h-8m0 -5h5l3 5\" />\n  <path d=\"M3 9l4 0\" />"}, {"name": "tag", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M7.5 7.5m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0\" />\n  <path d=\"M3 6v5.172a2 2 0 0 0 .586 1.414l7.71 7.71a2.41 2.41 0 0 0 3.408 0l5.592 -5.592a2.41 2.41 0 0 0 0 -3.408l-7.71 -7.71a2 2 0 0 0 -1.414 -.586h-5.172a3 3 0 0 0 -3 3z\" />"}, {"name": "tags", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M3 8v4.172a2 2 0 0 0 .586 1.414l5.71 5.71a2.41 2.41 0 0 0 3.408 0l3.592 -3.592a2.41 2.41 0 0 0 0 -3.408l-5.71 -5.71a2 2 0 0 0 -1.414 -.586h-4.172a2 2 0 0 0 -2 2z\" />\n  <path d=\"M18 19l1.592 -1.592a4.82 4.82 0 0 0 0 -6.816l-4.592 -4.592\" />\n  <path d=\"M7 10h-.01\" />"}, {"name": "discount", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M9 15l6 -6\" />\n  <circle cx=\"9.5\" cy=\"9.5\" r=\".5\" fill=\"currentColor\" />\n  <circle cx=\"14.5\" cy=\"14.5\" r=\".5\" fill=\"currentColor\" />\n  <path d=\"M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0\" />"}, {"name": "rosette-discount", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M9 15l6 -6\" />\n  <circle cx=\"9.5\" cy=\"9.5\" r=\".5\" fill=\"currentColor\" />\n  <circle cx=\"14.5\" cy=\"14.5\" r=\".5\" fill=\"currentColor\" />\n  <path d=\"M5 7.2a2.2 2.2 0 0 1 2.2 -2.2h1a2.2 2.2 0 0 0 1.55 -.64l.7 -.7a2.2 2.2 0 0 1 3.12 0l.7 .7a2.2 2.2 0 0 0 1.55 .64h1a2.2 2.2 0 0 1 2.2 2.2v1a2.2 2.2 0 0 0 .64 1.55l.7 .7a2.2 2.2 0 0 1 0 3.12l-.7 .7a2.2 2.2 0 0 0 -.64 1.55v1a2.2 2.2 0 0 1 -2.2 2.2h-1a2.2 2.2 0 0 0 -1.55 .64l-.7 .7a2.2 2.2 0 0 1 -3.12 0l-.7 -.7a2.2 2.2 0 0 0 -1.55 -.64h-1a2.2 2.2 0 0 1 -2.2 -2.2v-1a2.2 2.2 0 0 0 -.64 -1.55l-.7 -.7a2.2 2.2 0 0 1 0 -3.12l.7 -.7a2.2 2.2 0 0 0 .64 -1.55v-1\" />"}, {"name": "receipt", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M5 21v-16a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v16l-3 -2l-2 2l-2 -2l-2 2l-2 -2l-3 2m4 -14h6m-6 4h6m-2 4h2\" />"}, {"name": "receipt-2", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M5 21v-16a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v16l-3 -2l-2 2l-2 -2l-2 2l-2 -2l-3 2\" />\n  <path d=\"M14 8h-2.5a1.5 1.5 0 0 0 0 3h1a1.5 1.5 0 0 1 0 3h-2.5m2 0v1.5m0 -9v1.5\" />"}, {"name": "coin", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0\" />\n  <path d=\"M14.8 9a2 2 0 0 0 -1.8 -1h-2a2 2 0 1 0 0 4h2a2 2 0 1 1 0 4h-2a2 2 0 0 1 -1.8 -1\" />\n  <path d=\"M12 7v10\" />"}, {"name": "cash", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M7 15h-3a1 1 0 0 1 -1 -1v-8a1 1 0 0 1 1 -1h12a1 1 0 0 1 1 1v3\" />\n  <path d=\"M7 9m0 1a1 1 0 0 1 1 -1h12a1 1 0 0 1 1 1v8a1 1 0 0 1 -1 1h-12a1 1 0 0 1 -1 -1z\" />\n  <path d=\"M12 14a2 2 0 1 0 4 0a2 2 0 0 0 -4 0\" />"}, {"name": "credit-card", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M3 5m0 3a3 3 0 0 1 3 -3h12a3 3 0 0 1 3 3v8a3 3 0 0 1 -3 3h-12a3 3 0 0 1 -3 -3z\" />\n  <path d=\"M3 10l18 0\" />\n  <path d=\"M7 15l.01 0\" />\n  <path d=\"M11 15l2 0\" />"}, {"name": "building-store", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M3 21l18 0\" />\n  <path d=\"M3 7v1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1h-18l2 -4h14l2 4\" />\n  <path d=\"M5 21l0 -10.15\" />\n  <path d=\"M19 21l0 -10.15\" />\n  <path d=\"M9 21v-4a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v4\" />"}, {"name": "barcode", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M4 7v-1a2 2 0 0 1 2 -2h2\" />\n  <path d=\"M4 17v1a2 2 0 0 0 2 2h2\" />\n  <path d=\"M16 4h2a2 2 0 0 1 2 2v1\" />\n  <path d=\"M16 20h2a2 2 0 0 0 2 -2v-1\" />\n  <path d=\"M5 11h1v2h-1z\" />\n  <path d=\"M10 11l0 2\" />\n  <path d=\"M14 11h1v2h-1z\" />\n  <path d=\"M19 11l0 2\" />"}, {"name": "gift", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M3 8m0 1a1 1 0 0 1 1 -1h16a1 1 0 0 1 1 1v2a1 1 0 0 1 -1 1h-16a1 1 0 0 1 -1 -1z\" />\n  <path d=\"M12 8l0 13\" />\n  <path d=\"M19 12v7a2 2 0 0 1 -2 2h-10a2 2 0 0 1 -2 -2v-7\" />\n  <path d=\"M7.5 8a2.5 2.5 0 0 1 0 -5a4.8 8 0 0 1 4.5 5a4.8 8 0 0 1 4.5 -5a2.5 2.5 0 0 1 0 5\" />"}, {"name": "gift-card", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M3 5m0 3a3 3 0 0 1 3 -3h12a3 3 0 0 1 3 3v8a3 3 0 0 1 -3 3h-12a3 3 0 0 1 -3 -3z\" />\n  <path d=\"M7 16l3 -3l3 3\" />\n  <path d=\"M8 13c-.789 0 -2 -.672 -2 -1.5s.711 -1.5 1.5 -1.5c1.128 -.02 2.077 1.17 2.5 3c.423 -1.83 1.372 -3.02 2.5 -3c.789 0 1.5 .672 1.5 1.5s-1.211 1.5 -2 1.5h-4z\" />"}, {"name": "device-watch", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M6 9a3 3 0 0 1 3 -3h6a3 3 0 0 1 3 3v6a3 3 0 0 1 -3 3h-6a3 3 0 0 1 -3 -3v-6z\" />\n  <path d=\"M9 18v3h6v-3\" />\n  <path d=\"M9 6v-3h6v3\" />"}, {"name": "diamond", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M6 5h12l3 5l-8.5 9.5a.7 .7 0 0 1 -1 0l-8.5 -9.5l3 -5\" />\n  <path d=\"M10 12l-2 -2.2l.6 -1\" />"}, {"name": "perfume", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M10 6v3\" />\n  <path d=\"M14 6v3\" />\n  <path d=\"M5 9m0 2a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v8a2 2 0 0 1 -2 2h-10a2 2 0 0 1 -2 -2z\" />\n  <path d=\"M12 15m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0\" />\n  <path d=\"M9 3h6v3h-6z\" />"}, {"name": "scissors", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M6 7m-3 0a3 3 0 1 0 6 0a3 3 0 1 0 -6 0\" />\n  <path d=\"M6 17m-3 0a3 3 0 1 0 6 0a3 3 0 1 0 -6 0\" />\n  <path d=\"M8.6 8.6l10.4 10.4\" />\n  <path d=\"M8.6 15.4l10.4 -10.4\" />"}, {"name": "needle-thread", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M3 21c-.667 -.667 3.262 -6.236 11.785 -16.709a3.5 3.5 0 1 1 5.078 4.791c-10.575 8.612 -16.196 12.585 -16.863 11.918z\" />\n  <path d=\"M17.5 6.5l-1 1\" />\n  <path d=\"M17 7c-2.333 -2.667 -3.5 -4 -5 -4s-2 1 -2 2c0 4 8.161 8.406 6 11c-1.056 1.268 -3.363 1.285 -5.75 .808\" />\n  <path d=\"M5.739 15.425c-1.393 -.565 -3.739 -1.925 -3.739 -3.425\" />\n  <path d=\"M19.5 9.5l1.5 1.5\" />"}, {"name": "ruler-2", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M17 3l4 4l-14 14l-4 -4z\" />\n  <path d=\"M16 7l-1.5 -1.5\" />\n  <path d=\"M13 10l-1.5 -1.5\" />\n  <path d=\"M10 13l-1.5 -1.5\" />\n  <path d=\"M7 16l-1.5 -1.5\" />"}, {"name": "ironing-1", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M9 6h7.459a3 3 0 0 1 2.959 2.507l.577 3.464l.81 4.865a1 1 0 0 1 -.985 1.164h-16.82a7 7 0 0 1 7 -7h9.8\" />\n  <path d=\"M12 15h.01\" />"}, {"name": "spray", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M4 10m0 2a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v7a2 2 0 0 1 -2 2h-4a2 2 0 0 1 -2 -2z\" />\n  <path d=\"M6 10v-4a1 1 0 0 1 1 -1h2a1 1 0 0 1 1 1v4\" />\n  <path d=\"M15 7h.01\" />\n  <path d=\"M18 9h.01\" />\n  <path d=\"M18 5h.01\" />\n  <path d=\"M21 3h.01\" />\n  <path d=\"M21 7h.01\" />\n  <path d=\"M21 11h.01\" />\n  <path d=\"M10 7h1\" />"}, {"name": "wash-machine", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M5 3m0 2a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v14a2 2 0 0 1 -2 2h-10a2 2 0 0 1 -2 -2z\" />\n  <path d=\"M12 14m-4 0a4 4 0 1 0 8 0a4 4 0 1 0 -8 0\" />\n  <path d=\"M8 6h.01\" />\n  <path d=\"M11 6h.01\" />\n  <path d=\"M14 6h2\" />\n  <path d=\"M8 14c1.333 -.667 2.667 -.667 4 0c1.333 .667 2.667 .667 4 0\" />"}, {"name": "wallet", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M17 8v-3a1 1 0 0 0 -1 -1h-10a2 2 0 0 0 0 4h12a1 1 0 0 1 1 1v3m0 4v3a1 1 0 0 1 -1 1h-12a2 2 0 0 1 -2 -2v-12\" />\n  <path d=\"M20 12v4h-4a2 2 0 0 1 0 -4h4\" />"}, {"name": "briefcase", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M3 7m0 2a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v9a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2z\" />\n  <path d=\"M8 7v-2a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v2\" />\n  <path d=\"M12 12l0 .01\" />\n  <path d=\"M3 13a20 20 0 0 0 18 0\" />"}, {"name": "shopping-bag-check", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M11.5 21h-2.926a3 3 0 0 1 -2.965 -2.544l-1.255 -8.152a2 2 0 0 1 1.977 -2.304h11.339a2 2 0 0 1 1.977 2.304l-.5 3.248\" />\n  <path d=\"M9 11v-5a3 3 0 0 1 6 0v5\" />\n  <path d=\"M15 19l2 2l4 -4\" />"}, {"name": "shopping-bag-plus", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12.5 21h-3.926a3 3 0 0 1 -2.965 -2.544l-1.255 -8.152a2 2 0 0 1 1.977 -2.304h11.339a2 2 0 0 1 1.977 2.304l-.263 1.708\" />\n  <path d=\"M16 19h6\" />\n  <path d=\"M19 16v6\" />\n  <path d=\"M9 11v-5a3 3 0 0 1 6 0v5\" />"}, {"name": "basket-dollar", "group": "fashion", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M17 10l-2 -6\" />\n  <path d=\"M7 10l2 -6\" />\n  <path d=\"M13 20h-5.756a3 3 0 0 1 -2.965 -2.544l-1.255 -7.152a2 2 0 0 1 1.977 -2.304h13.999a2 2 0 0 1 1.977 2.304\" />\n  <path d=\"M10 14a2 2 0 1 0 4 0a2 2 0 0 0 -4 0\" />\n  <path d=\"M21 15h-2.5a1.5 1.5 0 0 0 0 3h1a1.5 1.5 0 0 1 0 3h-2.5\" />\n  <path d=\"M19 21v1m0 -8v1\" />"}, {"name": "star", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12 17.75l-6.172 3.245l1.179 -6.873l-5 -4.867l6.9 -1l3.086 -6.253l3.086 6.253l6.9 1l-5 4.867l1.179 6.873z\" />"}, {"name": "heart", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M19.5 12.572l-7.5 7.428l-7.5 -7.428a5 5 0 1 1 7.5 -6.566a5 5 0 1 1 7.5 6.572\" />"}, {"name": "coffee", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M3 14c.83 .642 2.077 1.017 3.5 1c1.423 .017 2.67 -.358 3.5 -1c.83 -.642 2.077 -1.017 3.5 -1c1.423 -.017 2.67 .358 3.5 1\" />\n  <path d=\"M8 3a2.4 2.4 0 0 0 -1 2a2.4 2.4 0 0 0 1 2\" />\n  <path d=\"M12 3a2.4 2.4 0 0 0 -1 2a2.4 2.4 0 0 0 1 2\" />\n  <path d=\"M3 10h14v5a6 6 0 0 1 -6 6h-2a6 6 0 0 1 -6 -6v-5z\" />\n  <path d=\"M16.746 16.726a3 3 0 1 0 .252 -5.555\" />"}, {"name": "music", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M3 17a3 3 0 1 0 6 0a3 3 0 0 0 -6 0\" />\n  <path d=\"M13 17a3 3 0 1 0 6 0a3 3 0 0 0 -6 0\" />\n  <path d=\"M9 17v-13h10v13\" />\n  <path d=\"M9 8h10\" />"}, {"name": "camera", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M5 7h1a2 2 0 0 0 2 -2a1 1 0 0 1 1 -1h6a1 1 0 0 1 1 1a2 2 0 0 0 2 2h1a2 2 0 0 1 2 2v9a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-9a2 2 0 0 1 2 -2\" />\n  <path d=\"M9 13a3 3 0 1 0 6 0a3 3 0 0 0 -6 0\" />"}, {"name": "bolt", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M13 3l0 7l6 0l-8 11l0 -7l-6 0l8 -11\" />"}, {"name": "planet", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M18.816 13.58c2.292 2.138 3.546 4 3.092 4.9c-.745 1.46 -5.783 -.259 -11.255 -3.838c-5.47 -3.579 -9.304 -7.664 -8.56 -9.123c.464 -.91 2.926 -.444 5.803 .805\" />\n  <path d=\"M12 12m-7 0a7 7 0 1 0 14 0a7 7 0 1 0 -14 0\" />"}, {"name": "send", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M10 14l11 -11\" />\n  <path d=\"M21 3l-6.5 18a.55 .55 0 0 1 -1 0l-3.5 -7l-7 -3.5a.55 .55 0 0 1 0 -1l18 -6.5\" />"}, {"name": "moon", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12 3c.132 0 .263 0 .393 0a7.5 7.5 0 0 0 7.92 12.446a9 9 0 1 1 -8.313 -12.454z\" />"}, {"name": "sun", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12 12m-4 0a4 4 0 1 0 8 0a4 4 0 1 0 -8 0\" />\n  <path d=\"M3 12h1m8 -9v1m8 8h1m-9 8v1m-6.4 -15.4l.7 .7m12.1 -.7l-.7 .7m0 11.4l.7 .7m-12.1 -.7l-.7 .7\" />"}, {"name": "cloud", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M6.657 18c-2.572 0 -4.657 -2.007 -4.657 -4.483c0 -2.475 2.085 -4.482 4.657 -4.482c.393 -1.762 1.794 -3.2 3.675 -3.773c1.88 -.572 3.956 -.193 5.444 1c1.488 1.19 2.162 3.007 1.77 4.769h.99c1.913 0 3.464 1.56 3.464 3.486c0 1.927 -1.551 3.487 -3.465 3.487h-11.878\" />"}, {"name": "rainbow", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M22 17c0 -5.523 -4.477 -10 -10 -10s-10 4.477 -10 10\" />\n  <path d=\"M18 17a6 6 0 1 0 -12 0\" />\n  <path d=\"M14 17a2 2 0 1 0 -4 0\" />"}, {"name": "confetti", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M4 5h2\" />\n  <path d=\"M5 4v2\" />\n  <path d=\"M11.5 4l-.5 2\" />\n  <path d=\"M18 5h2\" />\n  <path d=\"M19 4v2\" />\n  <path d=\"M15 9l-1 1\" />\n  <path d=\"M18 13l2 -.5\" />\n  <path d=\"M18 19h2\" />\n  <path d=\"M19 18v2\" />\n  <path d=\"M14 16.518l-6.518 -6.518l-4.39 9.58a1 1 0 0 0 1.329 1.329l9.579 -4.39z\" />"}, {"name": "sparkles", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M16 18a2 2 0 0 1 2 2a2 2 0 0 1 2 -2a2 2 0 0 1 -2 -2a2 2 0 0 1 -2 2zm0 -12a2 2 0 0 1 2 2a2 2 0 0 1 2 -2a2 2 0 0 1 -2 -2a2 2 0 0 1 -2 2zm-7 12a6 6 0 0 1 6 -6a6 6 0 0 1 -6 -6a6 6 0 0 1 -6 6a6 6 0 0 1 6 6z\" />"}, {"name": "balloon", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M14 8a2 2 0 0 0 -2 -2\" />\n  <path d=\"M6 8a6 6 0 1 1 12 0c0 4.97 -2.686 9 -6 9s-6 -4.03 -6 -9\" />\n  <path d=\"M12 17v1a2 2 0 0 1 -2 2h-3a2 2 0 0 0 -2 2\" />"}, {"name": "bike", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M5 18m-3 0a3 3 0 1 0 6 0a3 3 0 1 0 -6 0\" />\n  <path d=\"M19 18m-3 0a3 3 0 1 0 6 0a3 3 0 1 0 -6 0\" />\n  <path d=\"M12 19l0 -4l-3 -3l5 -4l2 3l3 0\" />\n  <path d=\"M17 5m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0\" />"}, {"name": "pizza", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12 21.5c-3.04 0 -5.952 -.714 -8.5 -1.983l8.5 -16.517l8.5 16.517a19.09 19.09 0 0 1 -8.5 1.983z\" />\n  <path d=\"M5.38 15.866a14.94 14.94 0 0 0 6.815 1.634a14.944 14.944 0 0 0 6.502 -1.479\" />\n  <path d=\"M13 11.01v-.01\" />\n  <path d=\"M11 14v-.01\" />"}, {"name": "ice-cream", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12 21.5v-4.5\" />\n  <path d=\"M8 17h8v-10a4 4 0 1 0 -8 0v10z\" />\n  <path d=\"M8 10.5l8 -3.5\" />\n  <path d=\"M8 14.5l8 -3.5\" />"}, {"name": "candy", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M7.05 11.293l4.243 -4.243a2 2 0 0 1 2.828 0l2.829 2.83a2 2 0 0 1 0 2.828l-4.243 4.243a2 2 0 0 1 -2.828 0l-2.829 -2.831a2 2 0 0 1 0 -2.828z\" />\n  <path d=\"M16.243 9.172l3.086 -.772a1.5 1.5 0 0 0 .697 -2.516l-2.216 -2.217a1.5 1.5 0 0 0 -2.44 .47l-1.248 2.913\" />\n  <path d=\"M9.172 16.243l-.772 3.086a1.5 1.5 0 0 1 -2.516 .697l-2.217 -2.216a1.5 1.5 0 0 1 .47 -2.44l2.913 -1.248\" />"}, {"name": "mug", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M4.083 5h10.834a1.08 1.08 0 0 1 1.083 1.077v8.615c0 2.38 -1.94 4.308 -4.333 4.308h-4.334c-2.393 0 -4.333 -1.929 -4.333 -4.308v-8.615a1.08 1.08 0 0 1 1.083 -1.077\" />\n  <path d=\"M16 8h2.5c1.38 0 2.5 1.045 2.5 2.333v2.334c0 1.288 -1.12 2.333 -2.5 2.333h-2.5\" />"}, {"name": "device-mobile", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M6 5a2 2 0 0 1 2 -2h8a2 2 0 0 1 2 2v14a2 2 0 0 1 -2 2h-8a2 2 0 0 1 -2 -2v-14z\" />\n  <path d=\"M11 4h2\" />\n  <path d=\"M12 17v.01\" />"}, {"name": "headphones", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M4 13m0 2a2 2 0 0 1 2 -2h1a2 2 0 0 1 2 2v3a2 2 0 0 1 -2 2h-1a2 2 0 0 1 -2 -2z\" />\n  <path d=\"M15 13m0 2a2 2 0 0 1 2 -2h1a2 2 0 0 1 2 2v3a2 2 0 0 1 -2 2h-1a2 2 0 0 1 -2 -2z\" />\n  <path d=\"M4 15v-3a8 8 0 0 1 16 0v3\" />"}, {"name": "map-pin", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M9 11a3 3 0 1 0 6 0a3 3 0 0 0 -6 0\" />\n  <path d=\"M17.657 16.657l-4.243 4.243a2 2 0 0 1 -2.827 0l-4.244 -4.243a8 8 0 1 1 11.314 0z\" />"}, {"name": "compass", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M8 16l2 -6l6 -2l-2 6l-6 2\" />\n  <path d=\"M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0\" />\n  <path d=\"M12 3l0 2\" />\n  <path d=\"M12 19l0 2\" />\n  <path d=\"M3 12l2 0\" />\n  <path d=\"M19 12l2 0\" />"}, {"name": "paw", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M14.7 13.5c-1.1 -2 -1.441 -2.5 -2.7 -2.5c-1.259 0 -1.736 .755 -2.836 2.747c-.942 1.703 -2.846 1.845 -3.321 3.291c-.097 .265 -.145 .677 -.143 .962c0 1.176 .787 2 1.8 2c1.259 0 3 -1 4.5 -1s3.241 1 4.5 1c1.013 0 1.8 -.823 1.8 -2c0 -.285 -.049 -.697 -.146 -.962c-.475 -1.451 -2.512 -1.835 -3.454 -3.538z\" />\n  <path d=\"M20.188 8.082a1.039 1.039 0 0 0 -.406 -.082h-.015c-.735 .012 -1.56 .75 -1.993 1.866c-.519 1.335 -.28 2.7 .538 3.052c.129 .055 .267 .082 .406 .082c.739 0 1.575 -.742 2.011 -1.866c.516 -1.335 .273 -2.7 -.54 -3.052z\" />\n  <path d=\"M9.474 9c.055 0 .109 0 .163 -.011c.944 -.128 1.533 -1.346 1.32 -2.722c-.203 -1.297 -1.047 -2.267 -1.932 -2.267c-.055 0 -.109 0 -.163 .011c-.944 .128 -1.533 1.346 -1.32 2.722c.204 1.293 1.048 2.267 1.933 2.267z\" />\n  <path d=\"M16.456 6.733c.214 -1.376 -.375 -2.594 -1.32 -2.722a1.164 1.164 0 0 0 -.162 -.011c-.885 0 -1.728 .97 -1.93 2.267c-.214 1.376 .375 2.594 1.32 2.722c.054 .007 .108 .011 .162 .011c.885 0 1.73 -.974 1.93 -2.267z\" />\n  <path d=\"M5.69 12.918c.816 -.352 1.054 -1.719 .536 -3.052c-.436 -1.124 -1.271 -1.866 -2.009 -1.866c-.14 0 -.277 .027 -.407 .082c-.816 .352 -1.054 1.719 -.536 3.052c.436 1.124 1.271 1.866 2.009 1.866c.14 0 .277 -.027 .407 -.082z\" />"}, {"name": "cat", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M20 3v10a8 8 0 1 1 -16 0v-10l3.432 3.432a7.963 7.963 0 0 1 4.568 -1.432c1.769 0 3.403 .574 4.728 1.546l3.272 -3.546z\" />\n  <path d=\"M2 16h5l-4 4\" />\n  <path d=\"M22 16h-5l4 4\" />\n  <path d=\"M12 16m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0\" />\n  <path d=\"M9 11v.01\" />\n  <path d=\"M15 11v.01\" />"}, {"name": "leaf", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M5 21c.5 -4.5 2.5 -8 7 -10\" />\n  <path d=\"M9 18c6.218 0 10.5 -3.288 11 -12v-2h-4.014c-9 0 -11.986 4 -12 9c0 1 0 3 2 5h3z\" />"}, {"name": "flower", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12 12m-3 0a3 3 0 1 0 6 0a3 3 0 1 0 -6 0\" />\n  <path d=\"M12 2a3 3 0 0 1 3 3c0 .562 -.259 1.442 -.776 2.64l-.724 1.36l1.76 -1.893c.499 -.6 .922 -1 1.27 -1.205a2.968 2.968 0 0 1 4.07 1.099a3.011 3.011 0 0 1 -1.09 4.098c-.374 .217 -.99 .396 -1.846 .535l-2.664 .366l2.4 .326c1 .145 1.698 .337 2.11 .576a3.011 3.011 0 0 1 1.09 4.098a2.968 2.968 0 0 1 -4.07 1.098c-.348 -.202 -.771 -.604 -1.27 -1.205l-1.76 -1.893l.724 1.36c.516 1.199 .776 2.079 .776 2.64a3 3 0 0 1 -6 0c0 -.562 .259 -1.442 .776 -2.64l.724 -1.36l-1.76 1.893c-.499 .601 -.922 1 -1.27 1.205a2.968 2.968 0 0 1 -4.07 -1.098a3.011 3.011 0 0 1 1.09 -4.098c.374 -.218 .99 -.396 1.846 -.536l2.664 -.366l-2.4 -.325c-1 -.145 -1.698 -.337 -2.11 -.576a3.011 3.011 0 0 1 -1.09 -4.099a2.968 2.968 0 0 1 4.07 -1.099c.348 .203 .771 .604 1.27 1.205l1.76 1.894c-1 -2.292 -1.5 -3.625 -1.5 -4a3 3 0 0 1 3 -3z\" />"}, {"name": "butterfly", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M12 18.176a3 3 0 1 1 -4.953 -2.449l-.025 .023a4.502 4.502 0 0 1 1.483 -8.75c1.414 0 2.675 .652 3.5 1.671a4.5 4.5 0 1 1 4.983 7.079a3 3 0 1 1 -4.983 2.25z\" />\n  <path d=\"M12 19v-10\" />\n  <path d=\"M9 3l3 2l3 -2\" />"}, {"name": "rocket", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M4 13a8 8 0 0 1 7 7a6 6 0 0 0 3 -5a9 9 0 0 0 6 -8a3 3 0 0 0 -3 -3a9 9 0 0 0 -8 6a6 6 0 0 0 -5 3\" />\n  <path d=\"M7 14a6 6 0 0 0 -3 6a6 6 0 0 0 6 -3\" />\n  <path d=\"M15 9m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0\" />"}, {"name": "camera-heart", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M10.5 20h-5.5a2 2 0 0 1 -2 -2v-9a2 2 0 0 1 2 -2h1a2 2 0 0 0 2 -2a1 1 0 0 1 1 -1h6a1 1 0 0 1 1 1a2 2 0 0 0 2 2h1a2 2 0 0 1 2 2v2\" />\n  <path d=\"M14.41 11.212a3 3 0 1 0 -4.15 4.231\" />\n  <path d=\"M18 22l3.35 -3.284a2.143 2.143 0 0 0 .005 -3.071a2.242 2.242 0 0 0 -3.129 -.006l-.224 .22l-.223 -.22a2.242 2.242 0 0 0 -3.128 -.006a2.143 2.143 0 0 0 -.006 3.071l3.355 3.296z\" />"}, {"name": "paper-bag", "group": "casual", "inner": "<path stroke=\"none\" d=\"M0 0h24v24H0z\" fill=\"none\"/>\n  <path d=\"M8 3h8a2 2 0 0 1 2 2v1.82a5 5 0 0 0 .528 2.236l.944 1.888a5 5 0 0 1 .528 2.236v5.82a2 2 0 0 1 -2 2h-12a2 2 0 0 1 -2 -2v-5.82a5 5 0 0 1 .528 -2.236l1.472 -2.944v-3a2 2 0 0 1 2 -2z\" />\n  <path d=\"M14 15m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0\" />\n  <path d=\"M6 21a2 2 0 0 0 2 -2v-5.82a5 5 0 0 0 -.528 -2.236l-1.472 -2.944\" />\n  <path d=\"M11 7h2\" />"}];

// --- SVG path parser / flattener ---
function parsePath(d){
  // tokenize
  const tokens = d.match(/[a-zA-Z]|-?(?:\d+\.?\d*|\.\d+)(?:e[-+]?\d+)?/g) || [];
  const cmds=[]; let i=0;
  while(i<tokens.length){
    const t=tokens[i];
    if(/[a-zA-Z]/.test(t)){cmds.push({c:t,a:[]}); i++;}
    else { if(cmds.length===0) cmds.push({c:'M',a:[]}); cmds[cmds.length-1].a.push(parseFloat(t)); i++; }
  }
  // expand implicit repeats
  const out=[];
  for(const cmd of cmds){
    const c=cmd.c; const a=cmd.a;
    const paramCounts={M:2,m:2,L:2,l:2,H:1,h:1,V:1,v:1,C:6,c:6,S:4,s:4,Q:4,q:4,T:2,t:2,A:7,a:7,Z:0,z:0};
    const n=paramCounts[c] ?? 0;
    if(n===0){out.push({c,a:[]}); continue;}
    if(a.length===0) continue;
    for(let k=0;k<a.length;k+=n){
      const chunk=a.slice(k,k+n);
      if(chunk.length<n) break;
      // after M/m subsequent pairs are L/l
      let cc=c;
      if((c==='M'||c==='m') && k>0) cc = (c==='M'?'L':'l');
      out.push({c:cc,a:chunk});
    }
  }
  return out;
}

function sampleCubic(p0,p1,p2,p3,steps){
  const pts=[];
  for(let i=1;i<=steps;i++){const t=i/steps,mt=1-t;
    pts.push([mt*mt*mt*p0[0]+3*mt*mt*t*p1[0]+3*mt*t*t*p2[0]+t*t*t*p3[0], mt*mt*mt*p0[1]+3*mt*mt*t*p1[1]+3*mt*t*t*p2[1]+t*t*t*p3[1]]);
  }
  return pts;
}
function sampleQuad(p0,p1,p2,steps){
  const pts=[];
  for(let i=1;i<=steps;i++){const t=i/steps,mt=1-t; pts.push([mt*mt*p0[0]+2*mt*t*p1[0]+t*t*p2[0], mt*mt*p0[1]+2*mt*t*p1[1]+t*t*p2[1]]); }
  return pts;
}
function sampleArc(x1,y1,x2,y2,rx,ry,phi,fa,fs,steps){
  // endpoint parameterization
  if(rx===0||ry===0) return [[x2,y2]];
  const rad=phi*Math.PI/180; const cos=Math.cos(rad), sin=Math.sin(rad);
  const dx=(x1-x2)/2, dy=(y1-y2)/2;
  const x1p=cos*dx+sin*dy, y1p=-sin*dx+cos*dy;
  let rxSq=rx*rx, rySq=ry*ry; const lam=(x1p*x1p)/rxSq + (y1p*y1p)/rySq;
  if(lam>1){const s=Math.sqrt(lam); rx*=s; ry*=s; rxSq=rx*rx; rySq=ry*ry;}
  let num=rxSq*rySq - rxSq*y1p*y1p - rySq*x1p*x1p;
  let den=rxSq*y1p*y1p + rySq*x1p*x1p;
  if(den===0) return [[x2,y2]];
  let mag=Math.sqrt(Math.max(0,num/den)); if(fa===fs) mag=-mag;
  const cxp=mag*(rx*y1p/ry), cyp=mag*(-ry*x1p/rx);
  const cx=cos*cxp - sin*cyp + (x1+x2)/2;
  const cy=sin*cxp + cos*cyp + (y1+y2)/2;
  function ang(ux,uy,vx,vy){const dot=ux*vx+uy*vy; const len=Math.sqrt((ux*ux+uy*uy)*(vx*vx+vy*vy)); let a=Math.acos(Math.min(1,Math.max(-1,dot/len))); if(ux*vy-uy*vx<0) a=-a; return a;}
  const th1=ang(1,0,(x1p-cxp)/rx,(y1p-cyp)/ry);
  let dth=ang((x1p-cxp)/rx,(y1p-cyp)/ry,(-x1p-cxp)/rx,(-y1p-cyp)/ry);
  if(!fs && dth>0) dth-=Math.PI*2; if(fs && dth<0) dth+=Math.PI*2;
  const pts=[];
  for(let i=1;i<=steps;i++){const t=i/steps; const th=th1+dth*t; const x=cx+rx*Math.cos(th)*cos - ry*Math.sin(th)*sin; const y=cy+rx*Math.cos(th)*sin + ry*Math.sin(th)*cos; pts.push([x,y]);}
  return pts;
}

function flattenCommands(cmds){
  const pts=[]; let cx=0,cy=0, sx=0,sy=0; let lastCtrl=null; let lastCmd='';
  function add(x,y){pts.push([x,y]); cx=x; cy=y;}
  for(const {c,a} of cmds){
    switch(c){
      case 'M': add(a[0],a[1]); sx=cx; sy=cy; lastCtrl=null; break;
      case 'm': add(cx+a[0],cy+a[1]); sx=cx; sy=cy; lastCtrl=null; break;
      case 'L': {const steps=Math.max(2,Math.ceil(Math.hypot(a[0]-cx,a[1]-cy)/2)); for(let i=1;i<=steps;i++){const t=i/steps; pts.push([cx+(a[0]-cx)*t, cy+(a[1]-cy)*t]);} cx=a[0];cy=a[1]; lastCtrl=null; break;}
      case 'l': {const x=cx+a[0],y=cy+a[1]; const steps=Math.max(2,Math.ceil(Math.hypot(a[0],a[1])/2)); for(let i=1;i<=steps;i++){const t=i/steps; pts.push([cx+a[0]*t, cy+a[1]*t]);} cx=x;cy=y; lastCtrl=null; break;}
      case 'H': {const steps=Math.max(2,Math.ceil(Math.abs(a[0]-cx)/2)); for(let i=1;i<=steps;i++){const t=i/steps; pts.push([cx+(a[0]-cx)*t,cy]);} cx=a[0]; lastCtrl=null; break;}
      case 'h': {const steps=Math.max(2,Math.ceil(Math.abs(a[0])/2)); for(let i=1;i<=steps;i++){const t=i/steps; pts.push([cx+a[0]*t,cy]);} cx+=a[0]; lastCtrl=null; break;}
      case 'V': {const steps=Math.max(2,Math.ceil(Math.abs(a[0]-cy)/2)); for(let i=1;i<=steps;i++){const t=i/steps; pts.push([cx,cy+(a[0]-cy)*t]);} cy=a[0]; lastCtrl=null; break;}
      case 'v': {const steps=Math.max(2,Math.ceil(Math.abs(a[0])/2)); for(let i=1;i<=steps;i++){const t=i/steps; pts.push([cx,cy+a[0]*t]);} cy+=a[0]; lastCtrl=null; break;}
      case 'C': {const p=sampleCubic([cx,cy],[a[0],a[1]],[a[2],a[3]],[a[4],a[5]],Math.max(6,Math.ceil((Math.hypot(a[0]-cx,a[1]-cy)+Math.hypot(a[2]-a[0],a[3]-a[1])+Math.hypot(a[4]-a[2],a[5]-a[3]))/2))); pts.push(...p); cx=a[4];cy=a[5]; lastCtrl=[a[2],a[3]]; break;}
      case 'c': {const p=sampleCubic([cx,cy],[cx+a[0],cy+a[1]],[cx+a[2],cy+a[3]],[cx+a[4],cy+a[5]],Math.max(6,Math.ceil((Math.hypot(a[0],a[1])+Math.hypot(a[2]-a[0],a[3]-a[1])+Math.hypot(a[4]-a[2],a[5]-a[3]))/2))); pts.push(...p); lastCtrl=[cx+a[2],cy+a[3]]; cx+=a[4];cy+=a[5]; break;}
      case 'S': {let x1=cx,y1=cy; if(lastCmd==='C'||lastCmd==='c'||lastCmd==='S'||lastCmd==='s'){x1=2*cx-lastCtrl[0]; y1=2*cy-lastCtrl[1];} const p=sampleCubic([cx,cy],[x1,y1],[a[0],a[1]],[a[2],a[3]],10); pts.push(...p); lastCtrl=[a[0],a[1]]; cx=a[2];cy=a[3]; break;}
      case 's': {let x1=cx,y1=cy; if(lastCmd==='C'||lastCmd==='c'||lastCmd==='S'||lastCmd==='s'){x1=2*cx-lastCtrl[0]; y1=2*cy-lastCtrl[1];} const p=sampleCubic([cx,cy],[x1,y1],[cx+a[0],cy+a[1]],[cx+a[2],cy+a[3]],10); pts.push(...p); lastCtrl=[cx+a[0],cy+a[1]]; cx+=a[2];cy+=a[3]; break;}
      case 'Q': {const p=sampleQuad([cx,cy],[a[0],a[1]],[a[2],a[3]],8); pts.push(...p); lastCtrl=[a[0],a[1]]; cx=a[2];cy=a[3]; break;}
      case 'q': {const p=sampleQuad([cx,cy],[cx+a[0],cy+a[1]],[cx+a[2],cy+a[3]],8); pts.push(...p); lastCtrl=[cx+a[0],cy+a[1]]; cx+=a[2];cy+=a[3]; break;}
      case 'T': {let x1=cx,y1=cy; if(lastCmd==='Q'||lastCmd==='q'||lastCmd==='T'||lastCmd==='t'){x1=2*cx-lastCtrl[0]; y1=2*cy-lastCtrl[1];} const p=sampleQuad([cx,cy],[x1,y1],[a[0],a[1]],8); pts.push(...p); lastCtrl=[x1,y1]; cx=a[0];cy=a[1]; break;}
      case 't': {let x1=cx,y1=cy; if(lastCmd==='Q'||lastCmd==='q'||lastCmd==='T'||lastCmd==='t'){x1=2*cx-lastCtrl[0]; y1=2*cy-lastCtrl[1];} const p=sampleQuad([cx,cy],[x1,y1],[cx+a[0],cy+a[1]],8); pts.push(...p); lastCtrl=[x1,y1]; cx+=a[0];cy+=a[1]; break;}
      case 'A': {const p=sampleArc(cx,cy,a[5],a[6],Math.abs(a[0]),Math.abs(a[1]),a[2],a[3],a[4],Math.max(8,Math.ceil((Math.abs(a[5]-cx)+Math.abs(a[6]-cy))/2))); pts.push(...p); cx=a[5];cy=a[6]; lastCtrl=null; break;}
      case 'a': {const p=sampleArc(cx,cy,cx+a[5],cy+a[6],Math.abs(a[0]),Math.abs(a[1]),a[2],a[3],a[4],Math.max(8,Math.ceil((Math.abs(a[5])+Math.abs(a[6]))/2))); pts.push(...p); cx+=a[5];cy+=a[6]; lastCtrl=null; break;}
      case 'Z': case 'z': {const steps=Math.max(2,Math.ceil(Math.hypot(sx-cx,sy-cy)/2)); for(let i=1;i<=steps;i++){const t=i/steps; pts.push([cx+(sx-cx)*t, cy+(sy-cy)*t]);} cx=sx;cy=sy; lastCtrl=null; break;}
      default: lastCtrl=null;
    }
    lastCmd=c;
  }
  return pts;
}

function extractShapes(inner){
  const shapes=[];
  // paths
  let m;
  const pathRe=/<path\s+[^>]*d="([^"]+)"[^>]*\/?>/g;
  while((m=pathRe.exec(inner))) shapes.push({type:'path',d:m[1]});
  // circles
  const circRe=/<circle\s+([^>]*?)\/?>/g;
  while((m=circRe.exec(inner))){
    const a=m[1]; const cx=parseFloat((a.match(/cx="([^"]+)"/)||[])[1]||0);
    const cy=parseFloat((a.match(/cy="([^"]+)"/)||[])[1]||0);
    const r=parseFloat((a.match(/r="([^"]+)"/)||[])[1]||0);
    shapes.push({type:'circle',cx,cy,r});
  }
  // lines
  const lineRe=/<line\s+([^>]*?)\/?>/g;
  while((m=lineRe.exec(inner))){
    const a=m[1]; const x1=parseFloat((a.match(/x1="([^"]+)"/)||[])[1]||0);
    const y1=parseFloat((a.match(/y1="([^"]+)"/)||[])[1]||0);
    const x2=parseFloat((a.match(/x2="([^"]+)"/)||[])[1]||0);
    const y2=parseFloat((a.match(/y2="([^"]+)"/)||[])[1]||0);
    shapes.push({type:'line',x1,y1,x2,y2});
  }
  // rects
  const rectRe=/<rect\s+([^>]*?)\/?>/g;
  while((m=rectRe.exec(inner))){
    const a=m[1]; const x=parseFloat((a.match(/x="([^"]+)"/)||[])[1]||0);
    const y=parseFloat((a.match(/y="([^"]+)"/)||[])[1]||0);
    const w=parseFloat((a.match(/width="([^"]+)"/)||[])[1]||0);
    const h=parseFloat((a.match(/height="([^"]+)"/)||[])[1]||0);
    const rx=parseFloat((a.match(/rx="([^"]+)"/)||[])[1]||0);
    shapes.push({type:'rect',x,y,w,h,rx});
  }
  // polyline / polygon
  const polyRe=/<poly(line|gon)\s+([^>]*?)\/?>/g;
  while((m=polyRe.exec(inner))){
    const kind=m[1]; const a=m[2]; const ptsStr=(a.match(/points="([^"]+)"/)||[])[1]||'';
    const nums=ptsStr.match(/-?(?:\d+\.?\d*|\.\d+)/g)||[];
    const pts=[]; for(let i=0;i+1<nums.length;i+=2) pts.push([parseFloat(nums[i]),parseFloat(nums[i+1])]);
    shapes.push({type:kind,pts});
  }
  // ellipse
  const ellRe=/<ellipse\s+([^>]*?)\/?>/g;
  while((m=ellRe.exec(inner))){
    const a=m[1]; const cx=parseFloat((a.match(/cx="([^"]+)"/)||[])[1]||0);
    const cy=parseFloat((a.match(/cy="([^"]+)"/)||[])[1]||0);
    const rx=parseFloat((a.match(/rx="([^"]+)"/)||[])[1]||0);
    const ry=parseFloat((a.match(/ry="([^"]+)"/)||[])[1]||0);
    shapes.push({type:'ellipse',cx,cy,rx,ry});
  }
  return shapes;
}

function sampleShape(shape){
  let pts=[];
  if(shape.type==='path'){
    pts = flattenCommands(parsePath(shape.d));
  } else if(shape.type==='circle'){
    const steps=Math.max(24, Math.ceil(2*Math.PI*shape.r/2));
    for(let i=0;i<=steps;i++){const t=i/steps*Math.PI*2; pts.push([shape.cx+shape.r*Math.cos(t), shape.cy+shape.r*Math.sin(t)]);} 
  } else if(shape.type==='ellipse'){
    const steps=Math.max(24, Math.ceil(2*Math.PI*Math.max(shape.rx,shape.ry)/2));
    for(let i=0;i<=steps;i++){const t=i/steps*Math.PI*2; pts.push([shape.cx+shape.rx*Math.cos(t), shape.cy+shape.ry*Math.sin(t)]);} 
  } else if(shape.type==='line'){
    const steps=Math.max(4,Math.ceil(Math.hypot(shape.x2-shape.x1,shape.y2-shape.y1)/2));
    for(let i=0;i<=steps;i++){const t=i/steps; pts.push([shape.x1+(shape.x2-shape.x1)*t, shape.y1+(shape.y2-shape.y1)*t]);}
  } else if(shape.type==='rect'){
    const {x,y,w,h,rx} = shape; const r=Math.min(rx||0,w/2,h/2);
    const segs=[];
    segs.push([[x+r,y],[x+w-r,y]]);
    if(r>0) segs.push(['arc',x+w-r,y+r,r,-Math.PI/2,0]);
    segs.push([[x+w,y+r],[x+w,y+h-r]]);
    if(r>0) segs.push(['arc',x+w-r,y+h-r,r,0,Math.PI/2]);
    segs.push([[x+w-r,y+h],[x+r,y+h]]);
    if(r>0) segs.push(['arc',x+r,y+h-r,r,Math.PI/2,Math.PI]);
    segs.push([[x+r,y+h],[x,y+r]]);
    if(r>0) segs.push(['arc',x+r,y+r,r,Math.PI,Math.PI*1.5]);
    for(const s of segs){
      if(s[0]==='arc'){
        const [,acx,acy,ar,a0,a1]=s; const steps=Math.max(4,Math.ceil(Math.abs(a1-a0)*ar/2));
        for(let i=0;i<=steps;i++){const t=i/steps; const a=a0+(a1-a0)*t; pts.push([acx+ar*Math.cos(a),acy+ar*Math.sin(a)]);} 
      } else {
        const [p0,p1]=s; const steps=Math.max(2,Math.ceil(Math.hypot(p1[0]-p0[0],p1[1]-p0[1])/2));
        for(let i=0;i<=steps;i++){const t=i/steps; pts.push([p0[0]+(p1[0]-p0[0])*t,p0[1]+(p1[1]-p0[1])*t]);}
      }
    }
  } else if(shape.type==='line' || shape.type==='polyline' || shape.type==='polygon'){
    const arr=shape.pts||[]; const loop = shape.type==='polygon';
    const len = arr.length + (loop?1:0);
    for(let i=0;i<len-1;i++){
      const p0=arr[i], p1=arr[(i+1)%arr.length];
      const steps=Math.max(2,Math.ceil(Math.hypot(p1[0]-p0[0],p1[1]-p0[1])/2));
      for(let j=0;j<=steps;j++){const t=j/steps; pts.push([p0[0]+(p1[0]-p0[0])*t,p0[1]+(p1[1]-p0[1])*t]);}
    }
  }
  return pts;
}

function iconPoints(icon){
  const shapes=extractShapes(icon.inner);
  let pts=[];
  for(const s of shapes) pts.push(...sampleShape(s));
  // normalize to center 12,12 (24x24)
  return pts;
}

// Precompute points for each icon
const ICON_PTS = ICONS.map(ic=>({name:ic.name, group:ic.group, pts:iconPoints(ic)})).filter(ic=>ic.pts.length>10);
console.log('Loaded icons:', ICON_PTS.length);

const mask = new Uint8Array(TILE*TILE);
const placements = []; // {name, group, x,y,scale,rot, inner}

function markDisk(x,y,r,val){
  const ir=Math.ceil(r);
  const x0=Math.max(0,Math.floor(x-ir)), x1=Math.min(TILE-1,Math.ceil(x+ir));
  const y0=Math.max(0,Math.floor(y-ir)), y1=Math.min(TILE-1,Math.ceil(y+ir));
  const rr=r*r;
  for(let yy=y0;yy<=y1;yy++){
    const dy=yy-y;
    for(let xx=x0;xx<=x1;xx++){
      const dx=xx-x;
      if(dx*dx+dy*dy<=rr) mask[yy*TILE+xx]=val;
    }
  }
}
function testDisk(x,y,r){
  const ir=Math.ceil(r);
  const x0=Math.max(0,Math.floor(x-ir)), x1=Math.min(TILE-1,Math.ceil(x+ir));
  const y0=Math.max(0,Math.floor(y-ir)), y1=Math.min(TILE-1,Math.ceil(y+ir));
  const rr=r*r;
  for(let yy=y0;yy<=y1;yy++){
    const dy=yy-y; const row=yy*TILE;
    for(let xx=x0;xx<=x1;xx++){
      const dx=xx-x;
      if(dx*dx+dy*dy<=rr && mask[row+xx]) return true;
    }
  }
  return false;
}

function transformPoints(pts, cx, cy, scale, rotDeg){
  const rad=rotDeg*Math.PI/180; const cos=Math.cos(rad), sin=Math.sin(rad);
  const out=[];
  for(const [px,py] of pts){
    const dx=(px-12)*scale, dy=(py-12)*scale;
    out.push([cx + dx*cos - dy*sin, cy + dx*sin + dy*cos]);
  }
  return out;
}

function stampOrTest(tpts, radius, doStamp){
  // also check wrapped copies for seamlessness
  const copies=[[0,0]];
  for(const [tx,ty] of tpts){
    if(tx-radius<0) copies.push([TILE,0]);
    if(tx+radius>=TILE) copies.push([-TILE,0]);
    if(ty-radius<0) copies.push([0,TILE]);
    if(ty+radius>=TILE) copies.push([0,-TILE]);
    if(tx-radius<0 && ty-radius<0) copies.push([TILE,TILE]);
    if(tx+radius>=TILE && ty-radius<0) copies.push([-TILE,TILE]);
    if(tx-radius<0 && ty+radius>=TILE) copies.push([TILE,-TILE]);
    if(tx+radius>=TILE && ty+radius>=TILE) copies.push([-TILE,-TILE]);
  }
  // unique copies
  const seen=new Set(); const uniq=[];
  for(const c of copies){const k=c[0]+','+c[1]; if(!seen.has(k)){seen.add(k); uniq.push(c);}}
  for(const [ox,oy] of uniq){
    for(const [tx,ty] of tpts){
      const x=tx+ox, y=ty+oy;
      if(x < -radius || y < -radius || x >= TILE+radius || y >= TILE+radius) continue;
      if(doStamp) markDisk(x,y,radius,1);
      else { if(x>=0&&x<TILE&&y>=0&&y<TILE){ if(testDisk(x,y,radius)) return false; } else {
        // wrapped check: map to inside
        const wx=((x%TILE)+TILE)%TILE, wy=((y%TILE)+TILE)%TILE;
        if(testDisk(wx,wy,radius)) return false;
      }}
    }
  }
  return true;
}

function canPlace(icon, cx, cy, scale, rot){
  const tpts = transformPoints(icon.pts, cx, cy, scale, rot);
  const radius = (STROKE_WIDTH/2) + GAP;
  // quick bounds reject? no, seamless
  return stampOrTest(tpts, radius, false);
}
function place(icon, cx, cy, scale, rot){
  const tpts = transformPoints(icon.pts, cx, cy, scale, rot);
  const radius = (STROKE_WIDTH/2) + GAP;
  stampOrTest(tpts, radius, true);
  placements.push({name:icon.name, group:icon.group, inner:icon.inner||ICONS.find(i=>i.name===icon.name).inner, x:cx,y:cy,scale,rot});
}

// attach inner to ICON_PTS
for(const ip of ICON_PTS){ ip.inner = ICONS.find(i=>i.name===ip.name).inner; }

function tryPlaceIcon(icon, minSize, maxSize, attempts){
  for(let i=0;i<attempts;i++){
    const size = rrand(minSize,maxSize);
    const scale = size/24; // icon is 24x24
    const rot = rrand(-35,35);
    const x = rrand(0,TILE);
    const y = rrand(0,TILE);
    if(canPlace(icon,x,y,scale,rot)){
      // avoid same icon adjacent: check recent placements
      const tooClose = placements.some(p=>p.name===icon.name && Math.hypot(((p.x-x+TILE*1.5)%TILE)-TILE/2, ((p.y-y+TILE*1.5)%TILE)-TILE/2) < 80);
      if(tooClose) continue;
      place(icon,x,y,scale,rot);
      return true;
    }
  }
  return false;
}

// synthetic filler icons (small)
const FILLERS = [
  {name:'dot', group:'filler', inner:'<circle cx="12" cy="12" r="2"/>', pts: (()=>{const p=[]; for(let i=0;i<=24;i++){const t=i/24*Math.PI*2; p.push([12+2*Math.cos(t),12+2*Math.sin(t)]);} return p;})()},
  {name:'dot2', group:'filler', inner:'<circle cx="12" cy="12" r="1.2"/>', pts: (()=>{const p=[]; for(let i=0;i<=20;i++){const t=i/20*Math.PI*2; p.push([12+1.2*Math.cos(t),12+1.2*Math.sin(t)]);} return p;})()},
  {name:'ring', group:'filler', inner:'<circle cx="12" cy="12" r="4"/>', pts: (()=>{const p=[]; for(let i=0;i<=28;i++){const t=i/28*Math.PI*2; p.push([12+4*Math.cos(t),12+4*Math.sin(t)]);} return p;})()},
  {name:'star4', group:'filler', inner:'<path d="M12 5l1.5 4.5L18 11l-4.5 1.5L12 17l-1.5-4.5L6 11l4.5-1.5z"/>', pts: []},
  {name:'sparkle', group:'filler', inner:'<path d="M12 4v16M4 12h16"/>', pts: []},
  {name:'curve1', group:'filler', inner:'<path d="M6 14c2-5 4 5 6 0s3 2 4 0"/>', pts: []},
  {name:'curve2', group:'filler', inner:'<path d="M7 9c3 6 7-6 10 0"/>', pts: []},
  {name:'cross', group:'filler', inner:'<path d="M8 8l8 8M16 8l-8 8"/>', pts: []},
  {name:'diamond-s', group:'filler', inner:'<path d="M12 6l4 6-4 6-4-6z"/>', pts: []},
  {name:'arc', group:'filler', inner:'<path d="M7 15a6 6 0 0 1 10 0"/>', pts: []},
];
for(const f of FILLERS){ if(f.pts.length===0) f.pts = iconPoints(f); }

const allMain = ICON_PTS.slice();
const fashion = allMain.filter(i=>i.group==='fashion');
const casual = allMain.filter(i=>i.group==='casual');

// balance 60/40 by weighting selection
function pickBalanced(){
  return (rand() < 0.6 ? (pick(fashion)||pick(allMain)) : (pick(casual)||pick(allMain)));
}

function packStage(label, minSize, maxSize, attemptsPerTry, maxRounds, sourceFn){
  let placed=0;
  for(let round=0; round<maxRounds; round++){
    let placedThisRound=0;
    // try many positions
    for(let i=0;i<attemptsPerTry;i++){
      const icon = sourceFn();
      const size = rrand(minSize,maxSize);
      const scale = size/24;
      const rot = rrand(-35,35);
      const x = rrand(0,TILE);
      const y = rrand(0,TILE);
      if(canPlace(icon,x,y,scale,rot)){
        // avoid same icon adjacent
        const tooClose = placements.some(p=>p.name===icon.name && Math.hypot(((p.x-x+TILE*1.5)%TILE)-TILE/2, ((p.y-y+TILE*1.5)%TILE)-TILE/2) < 70);
        if(tooClose) continue;
        place(icon,x,y,scale,rot);
        placed++; placedThisRound++;
      }
    }
    if(placedThisRound===0) break;
  }
  console.log(label+': placed', placed, 'total', placements.length);
}

console.log('Packing...');
packStage('Big', 44, 56, 4000, 40, pickBalanced);
packStage('Medium', 30, 40, 6000, 60, pickBalanced);
packStage('Small', 18, 26, 8000, 80, pickBalanced);
packStage('Fillers', 6, 14, 12000, 120, ()=>pick(FILLERS));
// extra fill passes with tiny dots
packStage('Fillers2', 6, 10, 10000, 80, ()=>pick(FILLERS));

function findEmptyAreas(){
  // find largest empty square roughly by scanning grid
  let maxEmpty = 0;
  const step = 2;
  for(let y=0;y<TILE;y+=step){
    for(let x=0;x<TILE;x+=step){
      if(mask[y*TILE+x]) continue;
      // grow square
      let size=step;
      let ok=true;
      while(ok && x+size<TILE && y+size<TILE && size<=40){
        // check new edges
        for(let xx=x;xx<x+size;xx+=2){ if(mask[(y+size-1)*TILE+xx]){ok=false;break;} }
        for(let yy=y;yy<y+size;yy+=2){ if(mask[yy*TILE+(x+size-1)]){ok=false;break;} }
        if(ok) size+=step;
      }
      if(size-step > maxEmpty) maxEmpty=size-step;
    }
  }
  return maxEmpty;
}

let empty = findEmptyAreas();
console.log('Max empty approx:', empty, 'px');
let guard=0;
while(empty > MAX_EMPTY && guard < 30){
  console.log('Filling gaps, pass', guard+1);
  packStage('GapFill'+guard, 6, 18, 15000, 60, ()=>pick(FILLERS));
  packStage('GapFillM'+guard, 14, 24, 8000, 40, pickBalanced);
  empty = findEmptyAreas();
  console.log('Max empty approx:', empty, 'px');
  guard++;
}

// Build SVG
function esc(s){return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
let svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${TILE}" height="${TILE}" viewBox="0 0 ${TILE} ${TILE}">\n`;
svg += `<g fill="none" stroke="${STROKE}" stroke-opacity="${STROKE_OPACITY}" stroke-linecap="round" stroke-linejoin="round">\n`;

// render placements; for seamless edges draw wrapped copies when crossing
for(const p of placements){
  const copies=[[0,0]];
  const margin = p.scale*14;
  if(p.x-margin<0) copies.push([TILE,0]);
  if(p.x+margin>TILE) copies.push([-TILE,0]);
  if(p.y-margin<0) copies.push([0,TILE]);
  if(p.y+margin>TILE) copies.push([0,-TILE]);
  if(p.x-margin<0 && p.y-margin<0) copies.push([TILE,TILE]);
  if(p.x+margin>TILE && p.y-margin<0) copies.push([-TILE,TILE]);
  if(p.x-margin<0 && p.y+margin>TILE) copies.push([TILE,-TILE]);
  if(p.x+margin>TILE && p.y+margin>TILE) copies.push([-TILE,-TILE]);
  const seen=new Set();
  for(const [ox,oy] of copies){
    const k=ox+','+oy; if(seen.has(k)) continue; seen.add(k);
    const tx=(p.x+ox).toFixed(2), ty=(p.y+oy).toFixed(2), rot=p.rot.toFixed(2), sc=p.scale.toFixed(3);
    // keep stroke-width consistent: scale geometry but compensate stroke
    const sw = (STROKE_WIDTH / p.scale).toFixed(3);
    svg += `<g transform="translate(${tx} ${ty}) rotate(${rot}) scale(${sc}) translate(-12 -12)" stroke-width="${sw}">${p.inner}</g>\n`;
  }
}

svg += `</g>\n</svg>\n`;

fs.mkdirSync(path.dirname(OUT), { recursive: true });
fs.writeFileSync(OUT, svg);
console.log('Wrote', OUT, 'size', (svg.length/1024).toFixed(1)+'KB', 'placements', placements.length);
