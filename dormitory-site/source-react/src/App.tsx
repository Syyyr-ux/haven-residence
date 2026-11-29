import { FormEvent, useEffect, useState } from 'react'

const slides = [
  { image: 'images/twin-comfort.png', label: 'Comfort Twin, 2 persons' },
  { image: 'images/four-studio.png', label: 'Social Studio, 4 persons' },
  { image: 'images/twin-study.png', label: 'Study Twin, 2 persons' },
]

const roomOptions = {
  2: [
    {
      image: 'images/twin-comfort.png',
      name: 'Comfort Twin',
      description: 'Bright, balanced and made for easy everyday living.',
      price: '₱8,900',
      monthly: 8900,
    },
    {
      image: 'images/twin-study.png',
      name: 'Study Twin',
      description: 'A calm room with extra desk space for focused days.',
      price: '₱9,400',
      monthly: 9400,
    },
  ],
  4: [
    {
      image: 'images/four-studio.png',
      name: 'Social Studio',
      description: 'A spacious shared room with four personal study zones.',
      price: '₱6,200',
      monthly: 6200,
    },
    {
      image: 'images/twin-comfort.png',
      name: 'Garden Quad',
      description: 'Warm shared living with plenty of natural light.',
      price: '₱6,700',
      monthly: 6700,
    },
  ],
}

const facilities = [
  ['wifi', 'Fast Wi-Fi', 'Reliable connection throughout the building.'],
  ['desk', 'Study desks', 'A dedicated workspace for every resident.'],
  ['snow', 'Air conditioning', 'Comfortable rooms in every season.'],
  ['lock', 'Lockable cabinets', 'Personal storage that stays personal.'],
  ['shield', '24-hour security', 'On-site support, day and night.'],
  ['tool', 'Maintenance help', 'Quick assistance when something needs care.'],
]

type Room = (typeof roomOptions)[2][number]

const peso = (n: number) => '₱' + n.toLocaleString('en-PH')

async function postForm(url: string, data: FormData): Promise<{ ok: boolean; message: string }> {
  try {
    const res = await fetch(url, { method: 'POST', body: data })
    return await res.json()
  } catch {
    return { ok: false, message: 'Could not send. Make sure Apache and MySQL are running and open the site from http://localhost/dormitory-site/' }
  }
}

function Icon({ name, size = 24 }: { name: string; size?: number }) {
  const paths: Record<string, React.ReactNode> = {
    wifi: <><path d="M5 12.5a10 10 0 0 1 14 0" /><path d="M8.5 16a5 5 0 0 1 7 0" /><path d="M12 20h.01" /></>,
    desk: <><path d="M4 10h16v4H4z" /><path d="M6 14v6M18 14v6M9 6h6v4H9z" /></>,
    snow: <><path d="M12 2v20M4.5 6.5l15 11M19.5 6.5l-15 11" /><path d="m9 4 3 3 3-3M9 20l3-3 3 3" /></>,
    lock: <><rect x="5" y="10" width="14" height="11" rx="2" /><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3" /></>,
    shield: <><path d="M12 3 5 6v5c0 4.7 2.9 8.2 7 10 4.1-1.8 7-5.3 7-10V6z" /><path d="m9.5 12 1.8 1.8 3.7-4" /></>,
    tool: <path d="M14.7 6.3a4 4 0 0 0-5-5L12 3.6 9.6 6 7.3 3.7a4 4 0 0 0 5 5l-8.8 8.8a2.1 2.1 0 1 0 3 3l8.2-8.2a4 4 0 0 0 5-5L17.4 9 15 6.6z" />,
    arrow: <><path d="M5 12h14" /><path d="m14 7 5 5-5 5" /></>,
    menu: <><path d="M4 8h16M4 16h16" /></>,
    close: <><path d="m6 6 12 12M18 6 6 18" /></>,
    chevron: <path d="m9 18 6-6-6-6" />,
    calendar: <><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M16 3v4M8 3v4M3 10h18" /></>,
  }
  return <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{paths[name]}</svg>
}

const STAY_PRESETS = ['3', '6', '12']

function StayInput({ stay, setStay, name }: { stay: string; setStay: (value: string) => void; name?: string }) {
  const [customMode, setCustomMode] = useState(false)
  const custom = customMode || !STAY_PRESETS.includes(stay)
  return (
    <>
      <select
        name={custom ? undefined : name}
        value={custom ? 'custom' : stay}
        onChange={(e) => {
          if (e.target.value === 'custom') { setCustomMode(true) } else { setCustomMode(false); setStay(e.target.value) }
        }}
      >
        <option value="3">3 months</option>
        <option value="6">6 months</option>
        <option value="12">12 months</option>
        <option value="custom">Other (type it in)</option>
      </select>
      {custom && (
        <input
          className="stay-custom"
          name={name}
          type="number"
          inputMode="numeric"
          min={1}
          max={36}
          step={1}
          value={stay}
          onChange={(e) => setStay(e.target.value)}
          placeholder="Number of months (1-36)"
          aria-label="Number of months"
          required
        />
      )}
    </>
  )
}

function App() {
  const [scrolled, setScrolled] = useState(false)
  const [menuOpen, setMenuOpen] = useState(false)
  const [slide, setSlide] = useState(0)
  const [capacity, setCapacity] = useState<2 | 4>(2)
  const [reservationSent, setReservationSent] = useState(false)
  const [requestSent, setRequestSent] = useState(false)
  const [selected, setSelected] = useState<{ room: Room; cap: 2 | 4 }>({ room: roomOptions[2][0], cap: 2 })
  const [moveIn, setMoveIn] = useState('')
  const [stay, setStay] = useState('6')
  const [sending, setSending] = useState(false)
  const [reservationError, setReservationError] = useState('')
  const [requestError, setRequestError] = useState('')
  const today = new Date().toISOString().slice(0, 10)
  const months = Math.min(36, Math.max(1, Math.round(Number(stay)) || 6))

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 48)
    onScroll()
    window.addEventListener('scroll', onScroll, { passive: true })
    return () => window.removeEventListener('scroll', onScroll)
  }, [])

  useEffect(() => {
    const timer = window.setInterval(() => setSlide((current) => (current + 1) % slides.length), 6500)
    return () => window.clearInterval(timer)
  }, [])

  const changeSlide = (direction: number) => {
    setSlide((current) => (current + direction + slides.length) % slides.length)
  }

  const submitReservation = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    data.set('room', selected.room.name)
    setSending(true)
    setReservationError('')
    const result = await postForm('admin/submit_reservation.php', data)
    setSending(false)
    if (result.ok) setReservationSent(true)
    else setReservationError(result.message)
  }

  const submitRequest = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    setSending(true)
    setRequestError('')
    const result = await postForm('admin/submit_request.php', data)
    setSending(false)
    if (result.ok) setRequestSent(true)
    else setRequestError(result.message)
  }

  return (
    <main>
      <header className={`top-nav ${scrolled || menuOpen ? 'top-nav--solid' : ''}`}>
        <a className="brand" href="#top" aria-label="Haven Residences home">
          <img className="brand-mark" src="logo.png" alt="" />
          <span>Haven Residences</span>
        </a>
        <nav className={`nav-links ${menuOpen ? 'nav-links--open' : ''}`} aria-label="Main navigation">
          <a href="#rooms" onClick={() => setMenuOpen(false)}>Rooms</a>
          <a href="#facilities" onClick={() => setMenuOpen(false)}>Facilities</a>
          <a href="#reserve" onClick={() => setMenuOpen(false)}>Reserve</a>
          <a href="#report" onClick={() => setMenuOpen(false)}>Report a problem</a>
          <div className="nav-actions">
            <a className="button button--small button--coral" href="#reserve" onClick={() => setMenuOpen(false)}>Reserve</a>
            <a className="button button--small button--ghost" href="admin/login.php">Admin login</a>
          </div>
        </nav>
        <button className="menu-button" type="button" onClick={() => setMenuOpen(!menuOpen)} aria-label={menuOpen ? 'Close menu' : 'Open menu'} aria-expanded={menuOpen}>
          <Icon name={menuOpen ? 'close' : 'menu'} />
        </button>
      </header>

      <section className="hero" id="top">
        {slides.map((item, index) => (
          <img className={`hero-image ${index === slide ? 'hero-image--active' : ''}`} src={item.image} alt={item.label} key={item.label} />
        ))}
        <div className="hero-overlay" />
        <div className="hero-content">
          <p className="eyebrow eyebrow--light">Student living, thoughtfully done</p>
          <h1>Your <em>comfort</em><br />outside home</h1>
        </div>
        <div className="slider-controls">
          <div className="slide-arrows">
            <button onClick={() => changeSlide(-1)} aria-label="Previous room"><Icon name="chevron" /></button>
            <button onClick={() => changeSlide(1)} aria-label="Next room"><Icon name="chevron" /></button>
          </div>
          <div className="slide-dots" aria-label="Choose slide">
            {slides.map((item, index) => <button className={index === slide ? 'active' : ''} onClick={() => setSlide(index)} aria-label={`Show ${item.label}`} key={item.label} />)}
          </div>
          <span className="caption-pill">{slides[slide].label}</span>
        </div>
        <form className="booking-bar" onSubmit={(event) => { event.preventDefault(); document.querySelector('#rooms')?.scrollIntoView({ behavior: 'smooth' }) }}>
          <label>
            <span>Room type</span>
            <select value={capacity} onChange={(e) => setCapacity(Number(e.target.value) as 2 | 4)}><option value={2}>2 persons</option><option value={4}>4 persons</option></select>
          </label>
          <label>
            <span>Move-in date</span>
            <input type="date" min={today} value={moveIn} onChange={(e) => setMoveIn(e.target.value)} required />
          </label>
          <label>
            <span>Stay</span>
            <StayInput stay={stay} setStay={setStay} />
          </label>
          <button className="button button--navy" type="submit">Check rooms <Icon name="arrow" size={20} /></button>
        </form>
      </section>

      <section className="section how">
        <div className="section-heading">
          <p className="eyebrow">A simple way to settle in</p>
          <h2>From room search to <em>move-in</em></h2>
        </div>
        <div className="steps">
          {[
            ['01', 'Pick a room', 'Explore our room types and choose the fit that feels right.'],
            ['02', 'Send your reservation', 'Tell us your details and preferred move-in date.'],
            ['03', 'Confirm and move in', 'We’ll contact you to confirm everything before arrival.'],
          ].map(([number, title, copy]) => (
            <article className="step" key={number}>
              <span>{number}</span>
              <div><h3>{title}</h3><p>{copy}</p></div>
            </article>
          ))}
        </div>
      </section>

      <section className="section rooms-section" id="rooms">
        <div className="rooms-header">
          <div className="section-heading">
            <p className="eyebrow">Rooms made for real life</p>
            <h2>Find your <em>space</em></h2>
          </div>
          <div className="toggle" aria-label="Room capacity">
            <button className={capacity === 2 ? 'active' : ''} onClick={() => setCapacity(2)}>2 persons</button>
            <button className={capacity === 4 ? 'active' : ''} onClick={() => setCapacity(4)}>4 persons</button>
          </div>
        </div>
        <div className="room-grid">
          {roomOptions[capacity].map((room) => (
            <article className={`room-card ${selected.room.name === room.name ? 'room-card--selected' : ''}`} key={room.name}>
              <div className="room-photo"><img src={room.image} alt={`${room.name} student room`} /><span className="tag">{capacity} persons</span></div>
              <div className="room-info">
                <div><h3>{room.name}</h3><p>{room.description}</p></div>
                <div className="room-bottom">
                  <p className="price"><strong>{room.price}</strong><span>per person / month</span></p>
                  <a className="text-button" href="#reserve" onClick={() => setSelected({ room, cap: capacity })}>Select this room <Icon name="arrow" size={19} /></a>
                </div>
              </div>
            </article>
          ))}
        </div>
      </section>

      <section className="section facilities-section" id="facilities">
        <div className="section-heading section-heading--center">
          <p className="eyebrow">Everything within reach</p>
          <h2>Made for <em>everyday ease</em></h2>
        </div>
        <div className="facilities-grid">
          {facilities.map(([icon, title, copy]) => (
            <article className="facility-card" key={title}>
              <span className="icon-circle"><Icon name={icon} /></span>
              <div><h3>{title}</h3><p>{copy}</p></div>
            </article>
          ))}
        </div>
      </section>

      <section className="section reserve-section" id="reserve">
        <div className="reserve-photo">
          <img src={selected.room.image} alt={`${selected.room.name} room`} />
          <div className="summary-card">
            <div><span>Your room</span><strong>{selected.room.name}</strong></div>
            <div><span>Per person / month</span><strong>{selected.room.price}</strong></div>
            <div className="summary-total"><span>{months}-month total</span><strong>{peso(selected.room.monthly * months)}</strong></div>
          </div>
        </div>
        <div className="reserve-content">
          <div className="section-heading">
            <p className="eyebrow">Reserve your room</p>
            <h2>Your next chapter<br /><em>starts here</em></h2>
            <p className="heading-copy">Send your details and our residence team will contact you within one business day.</p>
          </div>
          {reservationSent ? (
            <div className="success-message"><span>01</span><h3>Reservation received</h3><p>Thank you. We’ll be in touch soon to confirm your room.</p></div>
          ) : (
            <form className="form-grid" onSubmit={submitReservation}>
              <label className="field field--wide"><span>Full name</span><input name="name" placeholder="Your full name" autoComplete="name" required /></label>
              <label className="field field--wide"><span>Contact number</span><input name="contact" type="tel" placeholder="+63 900 000 0000" autoComplete="tel" required /></label>
              <label className="field"><span>Move-in date</span><input name="date" type="date" min={today} value={moveIn} onChange={(e) => setMoveIn(e.target.value)} required /></label>
              <label className="field"><span>Stay length</span><StayInput stay={stay} setStay={setStay} name="months" /></label>
              <input className="hp" name="website" tabIndex={-1} autoComplete="off" aria-hidden="true" />
              {reservationError && <p className="form-error field--wide" role="alert">{reservationError}</p>}
              <button className="button button--coral button--submit field--wide" type="submit" disabled={sending}>Send reservation <Icon name="arrow" size={20} /></button>
            </form>
          )}
        </div>
      </section>

      <section className="report-section" id="report">
        <div className="report-intro">
          <p className="eyebrow eyebrow--coral">Resident support</p>
          <h2>Something not<br /><em>quite right?</em></h2>
          <p>Let us know what needs attention. Our maintenance team will review your request as soon as possible.</p>
          <div className="support-note"><span>24/7</span><p>For urgent concerns, contact the front desk directly.</p></div>
        </div>
        <div className="report-card">
          {requestSent ? (
            <div className="success-message success-message--report"><span>Thank you</span><h3>Your request is with us</h3><p>Our team will review the details and contact you if needed.</p></div>
          ) : (
            <form className="form-grid" onSubmit={submitRequest}>
              <label className="field"><span>Name</span><input name="name" placeholder="Your name" autoComplete="name" required /></label>
              <label className="field"><span>Room number</span><input name="room" placeholder="e.g. 304" required /></label>
              <label className="field field--wide"><span>Contact <small>Optional</small></span><input name="contact" type="tel" placeholder="+63 900 000 0000" autoComplete="tel" /></label>
              <label className="field field--wide"><span>Type of problem</span><select name="category" defaultValue="" required><option value="" disabled>Select a category</option><option>Plumbing</option><option>Electrical</option><option>Air conditioning</option><option>Furniture</option><option>Internet</option><option>Cleaning</option><option>Other</option></select></label>
              <label className="field field--wide"><span>Description</span><textarea name="details" maxLength={1000} placeholder="Tell us what happened and where..." required /></label>
              <input className="hp" name="website" tabIndex={-1} autoComplete="off" aria-hidden="true" />
              {requestError && <p className="form-error field--wide" role="alert">{requestError}</p>}
              <button className="button button--coral button--submit field--wide" type="submit" disabled={sending}>Send request <Icon name="arrow" size={20} /></button>
            </form>
          )}
        </div>
      </section>

      <footer>
        <div className="footer-brand">
          <a className="brand" href="#top"><img className="brand-mark" src="logo.png" alt="" /><span>Haven Residences</span></a>
          <p>A calmer place to live, learn, and feel at home.</p>
        </div>
        <div><span className="footer-label">Visit</span><p>128 University Avenue<br />Quezon City, Metro Manila</p></div>
        <div><span className="footer-label">Front desk</span><p>Mon–Sat, 8:00–20:00<br />Sunday, 9:00–17:00</p></div>
        <div><span className="footer-label">Contact</span><p>hello@dormitory.ph<br />+63 2 8123 4567</p></div>
        <div><span className="footer-label">Staff</span><a className="footer-link" href="admin/login.php">Admin login <Icon name="arrow" size={17} /></a></div>
        <p className="copyright">© 2026 Haven Residences. Rest well. Study well.</p>
      </footer>
    </main>
  )
}

export default App
