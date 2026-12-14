import Constants from 'expo-constants';
import { Platform } from 'react-native';
import { getItem, setItem } from './storage';

const SERVER_KEY = 'beacon.server';

export function defaultServer() {
  if (process.env.EXPO_PUBLIC_API_URL) return process.env.EXPO_PUBLIC_API_URL;
  if (Platform.OS === 'web' && typeof location !== 'undefined') return `${location.origin}/Beacon/api`;
  const host = (Constants.expoConfig?.hostUri || '').split(':')[0];
  return host ? `http://${host}/Beacon/api` : 'http://192.168.1.10/Beacon/api';
}

let server = null;
let token = null;

export async function loadServer() {
  server = (await getItem(SERVER_KEY)) || defaultServer();
  return server;
}
export function getServer() {
  return server || defaultServer();
}
export async function saveServer(url) {
  server = url.trim().replace(/\/+$/, '');
  await setItem(SERVER_KEY, server);
  return server;
}
export function siteRoot() {
  return getServer().replace(/\/api$/, '');
}

export function setToken(t) {
  token = t;
}

export class ApiError extends Error {
  constructor(message, status = 0, fields = {}) {
    super(message);
    this.status = status;
    this.fields = fields;
  }
}

export async function api(path, { method = 'GET', json, form } = {}) {
  const headers = { Accept: 'application/json' };
  if (token) headers.Authorization = `Bearer ${token}`;
  let body;
  if (json) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(json);
  } else if (form) {
    body = form;
  }

  let res;
  try {
    const ctrl = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), form || json?.photo_base64 ? 60000 : 15000);
    res = await fetch(`${getServer()}/${path}`, { method, headers, body, signal: ctrl.signal });
    clearTimeout(timer);
  } catch {
    throw new ApiError(`Can’t reach the BEACON server at ${getServer()}. Check that XAMPP is running and your phone is on the same Wi-Fi.`);
  }

  let data = {};
  try {
    data = await res.json();
  } catch {}
  if (!res.ok) {
    if (res.status === 401 && onUnauthorized) onUnauthorized();
    throw new ApiError(data.error || `The server answered ${res.status}.`, res.status, data.fields || {});
  }
  return data;
}

let onUnauthorized = null;
export function setUnauthorizedHandler(fn) {
  onUnauthorized = fn;
}
