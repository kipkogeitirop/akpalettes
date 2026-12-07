import { Link, usePage } from '@inertiajs/react';
import ArrowIcon from '../Components/ArrowIcon';
import Seo from '../Components/Seo';
import useContact from '../Components/useContact';
import WhatsAppIcon from '../Components/WhatsAppIcon';

export default function ArtistCard({ seo }) {
    const { siteContent } = usePage().props;
    const { email, hasMobile, mobileNumber, hasWhatsApp, whatsappNumber, whatsappUrl } = useContact();
    const instagramHandle = siteContent.instagram_handle?.replace(/^@/, '');

    return (
        <>
            <Seo seo={seo} />

            <main className="artist-card-page">
                <header className="artist-card-page-header">
                    <Link href="/" aria-label="AK PALETTES home">
                        <img src="/images/brand/ak-palettes-logo-header.png" alt="AK PALETTES" width="405" height="112" />
                    </Link>
                    <a className="artist-card-site-link" href="https://www.akpalettes.com">
                        www.akpalettes.com <ArrowIcon diagonal />
                    </a>
                </header>

                <article className="artist-card">
                    <div className="artist-card-visual">
                        <img
                            className="artist-card-portrait"
                            src="/images/aloknanda-kundu.jpg"
                            alt="Aloknanda Kundu"
                            width="640"
                            height="768"
                        />
                        <div className="artist-card-visual-brand">
                            <img src="/images/brand/ak-palettes-logo-light.png" alt="" width="511" height="160" />
                            <p>Where colours become stories.</p>
                        </div>
                    </div>

                    <div className="artist-card-content">
                        <p className="artist-card-role"><span /> Artist &amp; Painter</p>
                        <h1>Aloknanda <em>Kundu</em></h1>
                        <p className="artist-card-intro">
                            Stories of colour, culture and memory — inspired by Indian traditions, African cultures and the natural world.
                        </p>

                        <div className="artist-card-actions">
                            {hasWhatsApp && (
                                <a
                                    className="artist-card-action artist-card-action--whatsapp"
                                    href={whatsappUrl()}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <WhatsAppIcon /> Message on WhatsApp
                                </a>
                            )}
                            {hasMobile && (
                                <a className="artist-card-action artist-card-action--outline" href={`tel:${mobileNumber.replace(/[^\d+]/g, '')}`}>
                                    Call Aloknanda <ArrowIcon diagonal />
                                </a>
                            )}
                            <a className="artist-card-action artist-card-action--outline" href={`mailto:${email}`}>
                                Email Aloknanda <ArrowIcon diagonal />
                            </a>
                        </div>

                        <div className="artist-card-details">
                            {hasWhatsApp && (
                                <a href={whatsappUrl()} target="_blank" rel="noopener noreferrer">
                                    <span>WhatsApp</span>
                                    <strong>+{whatsappNumber}</strong>
                                </a>
                            )}
                            {hasMobile && (
                                <a href={`tel:${mobileNumber.replace(/[^\d+]/g, '')}`}>
                                    <span>Mobile</span>
                                    <strong>{mobileNumber}</strong>
                                </a>
                            )}
                            <a href={`mailto:${email}`}>
                                <span>Email</span>
                                <strong>{email}</strong>
                            </a>
                            {instagramHandle && (
                                <a href={`https://www.instagram.com/${instagramHandle}/`} target="_blank" rel="noopener noreferrer">
                                    <span>Instagram</span>
                                    <strong>@{instagramHandle}</strong>
                                </a>
                            )}
                        </div>

                        <Link className="artist-card-portfolio" href="/gallery">
                            Explore the artwork <ArrowIcon />
                        </Link>
                    </div>
                </article>

                <p className="artist-card-page-footer">AK PALETTES <span>✳</span> Aloknanda Kundu</p>
            </main>
        </>
    );
}
