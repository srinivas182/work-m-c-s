import { CallToAction } from './blocks/CallToAction';
import { Contact } from './blocks/Contact';
import { Faq } from './blocks/Faq';
import { FeatureGrid } from './blocks/FeatureGrid';
import { Footer } from './blocks/Footer';
import { Gallery } from './blocks/Gallery';
import { Header } from './blocks/Header';
import { Hero } from './blocks/Hero';
import { ImageText } from './blocks/ImageText';
import { OpeningHours } from './blocks/OpeningHours';
import { ServicesPrices } from './blocks/ServicesPrices';
import { Team } from './blocks/Team';
import { LatestPosts } from './blocks/LatestPosts';
import { Reviews } from './blocks/Reviews';
import { Testimonials } from './blocks/Testimonials';
import { Text } from './blocks/Text';
import { BeforeAfter } from './blocks/BeforeAfter';
import { Packages } from './blocks/Packages';
import { ClassTimetable } from './blocks/ClassTimetable';
import { FoodMenu } from './blocks/FoodMenu';
import { RoomsRates } from './blocks/RoomsRates';
import { Portfolio } from './blocks/Portfolio';
import { Accreditations } from './blocks/Accreditations';
import { ServiceAreas } from './blocks/ServiceAreas';
import { Form } from './blocks/Form';
import { QuoteForm } from './blocks/QuoteForm';
import { BookOnline } from './blocks/BookOnline';
import { ProductGrid } from './blocks/ProductGrid';
import { PromotionBanner } from './blocks/PromotionBanner';
import { Directions } from './blocks/Directions';
import { Video } from './blocks/Video';
import { Listings } from './blocks/Listings';
import { Logos } from './blocks/Logos';
import { Stats } from './blocks/Stats';
import { Estimate } from './blocks/Estimate';
import { Savings } from './blocks/Savings';
import { Steps } from './blocks/Steps';
import { Statement } from './blocks/Statement';
import { Marquee } from './blocks/Marquee';
import { ServiceCards } from './blocks/ServiceCards';
import type { BlockDefinition } from './types';

type AnyBlock = BlockDefinition<Record<string, unknown>>;
const as = (b: unknown) => b as AnyBlock;

/** Every block a page may contain. Types must match the server's format rule (^[A-Z][A-Za-z0-9]+$). */
export const BLOCKS: Record<string, AnyBlock> = Object.fromEntries(
  [
    Header,
    Hero,
    Statement,
    Marquee,
    ServiceCards,
    FeatureGrid,
    ServicesPrices,
    ImageText,
    Gallery,
    Testimonials,
    Reviews,
    LatestPosts,
    Team,
    OpeningHours,
    Contact,
    Faq,
    BeforeAfter,
    Packages,
    ClassTimetable,
    FoodMenu,
    RoomsRates,
    Portfolio,
    Accreditations,
    ServiceAreas,
    QuoteForm,
    Savings,
    Estimate,
    Form,
    BookOnline,
    ProductGrid,
    PromotionBanner,
    Stats,
    Steps,
    Logos,
    Directions,
    Video,
    Listings,
    Text,
    CallToAction,
    Footer,
  ].map((b) => [b.type, as(b)]),
);
