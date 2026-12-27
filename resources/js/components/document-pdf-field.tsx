import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface Props {
    maxFileKb: number;
    processing: boolean;
    percentage?: number;
    error?: string;
    onSelect: (file: File | null, error?: string) => void;
}
export function DocumentPdfField({ maxFileKb, processing, percentage, error, onSelect }: Props) {
    const maxMb = maxFileKb / 1024;
    return (
        <div className="space-y-2 rounded-lg border p-4">
            <Label htmlFor="file">PDF file</Label>
            <p id="file-help" className="text-muted-foreground text-sm">
                Maximum size: {maxMb} MB
            </p>
            <Input
                id="file"
                type="file"
                accept=".pdf,application/pdf"
                required
                aria-describedby="file-help file-error"
                onChange={(event) => {
                    const file = event.target.files?.[0] ?? null;

                    if (file && (!/\.pdf$/i.test(file.name) || file.size > maxFileKb * 1024 || !file.size)) {
                        event.target.value = '';

                        onSelect(null, 'Choose a non-empty PDF up to ' + maxMb + ' MB.');
                        return;
                    }
                    onSelect(file);
                }}
            />
            <InputError id="file-error" role="alert" message={error} />
            {processing && (
                <div role="status" className="flex items-center gap-3 text-sm">
                    <progress className="h-2 flex-1" aria-label="Upload progress" max={100} value={percentage} />
                    {percentage === 100 ? 'Saving…' : percentage != null ? percentage + '%' : 'Uploading…'}
                </div>
            )}
        </div>
    );
}
