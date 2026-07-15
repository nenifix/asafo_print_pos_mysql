const API_ROOT = "/api";

export function token() {
  return localStorage.getItem("asafo_token");
}

export async function api<T>(
  path: string,
  options: RequestInit = {},
): Promise<T> {
  const response = await fetch(`${API_ROOT}${path}`, {
    ...options,
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      ...(token() ? { Authorization: `Bearer ${token()}` } : {}),
      ...options.headers,
    },
  });
  if (response.status === 401) {
    localStorage.removeItem("asafo_token");
    window.location.href = "/login";
    throw new Error("Your session has expired.");
  }
  if (!response.ok) {
    const body = await response.json().catch(() => ({}));
    throw new Error(body.message || "The request could not be completed.");
  }
  if (response.status === 204) return undefined as T;
  return response.json();
}

export async function download(path: string, filename: string) {
  const response = await fetch(`${API_ROOT}${path}`, {
    headers: {
      Accept: "application/pdf",
      ...(token() ? { Authorization: `Bearer ${token()}` } : {}),
    },
  });
  if (!response.ok) throw new Error("The receipt PDF could not be generated.");
  const url = URL.createObjectURL(await response.blob());
  const link = document.createElement("a");
  link.href = url;
  link.download = filename;
  link.click();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}
