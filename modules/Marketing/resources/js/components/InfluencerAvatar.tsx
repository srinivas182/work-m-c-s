import { initials } from '../influencers';

const SIZES = { sm: 'h-10 w-10 text-sm', md: 'h-16 w-16 text-lg', lg: 'h-28 w-28 text-3xl' };

/** An influencer's photo, or their initials (sample profiles never show a face). */
export function InfluencerAvatar({
  name,
  photo,
  size = 'md',
}: {
  name: string;
  photo: string | null;
  size?: keyof typeof SIZES;
}) {
  return photo ? (
    <img src={photo} alt="" className={`${SIZES[size]} shrink-0 rounded-full object-cover`} />
  ) : (
    <span
      aria-hidden
      className={`${SIZES[size]} grid shrink-0 place-items-center rounded-full bg-[#F1EEFB] font-bold text-[#5A39D8]`}
    >
      {initials(name)}
    </span>
  );
}
