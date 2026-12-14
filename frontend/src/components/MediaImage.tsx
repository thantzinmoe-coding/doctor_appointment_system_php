import { useEffect, useState, type ImgHTMLAttributes } from 'react';
import { resolveMediaUrl } from '../lib/apiClient';

interface MediaImageProps extends Omit<ImgHTMLAttributes<HTMLImageElement>, 'src'> {
  src?: string | null;
  fallback?: string;
}

export function MediaImage({
  src,
  fallback = '/uploads/bx-user-circle.svg',
  alt = '',
  ...rest
}: MediaImageProps) {
  const resolvedFallback = resolveMediaUrl(fallback);
  const resolvedPrimary = resolveMediaUrl(src) || resolvedFallback;
  const [imgSrc, setImgSrc] = useState(resolvedPrimary);

  useEffect(() => {
    setImgSrc(resolveMediaUrl(src) || resolvedFallback);
  }, [src, resolvedFallback]);

  return (
    <img
      src={imgSrc}
      alt={alt}
      onError={() => {
        if (imgSrc !== resolvedFallback) {
          setImgSrc(resolvedFallback);
        }
      }}
      {...rest}
    />
  );
}
