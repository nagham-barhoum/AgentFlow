export const documentLabel = (value: string) => (value === 'faq' ? 'FAQ' : value.charAt(0).toUpperCase() + value.slice(1));
export const fileSize = (bytes: number) => (bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.ceil(bytes / 1024) + ' KB');
