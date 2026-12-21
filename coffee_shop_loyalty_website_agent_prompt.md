# Coffee Shop Website + Loyalty Card — Agent Build Prompt

## Project goal
Build a complete, responsive coffee shop website with a customer-facing digital loyalty program. The result should feel like a real, premium specialty coffee brand—not a generic admin dashboard or a template clone.

Use https://coffeelo.framer.website/ as the primary visual reference for its overall art direction:
- Warm, premium coffee-shop atmosphere
- Deep espresso-brown hero section
- Oversized, condensed uppercase headline
- Large, high-quality coffee photography
- Cream and warm-beige content sections
- Burnt-orange calls to action
- Clean product cards, editorial sections, testimonials, and a strong footer

Use the reference for inspiration only. Do not copy its exact text, logo, assets, or page layout pixel-for-pixel. Create an original coffee shop identity and original content.

## Brand direction
Working brand name: **SIP & SOUL COFFEE**
Tagline: **Good coffee. Good moments. Great rewards.**

Brand personality:
- Warm, welcoming, modern, and a little playful
- Quality-focused without feeling exclusive
- Simple language and clear calls to action
- Customer-first: make ordering and earning rewards feel effortless

## Default color system
Use these colors consistently. Define them as CSS variables or design tokens.

| Token | Hex | Use |
|---|---|---|
| Espresso | #24160F | Main dark backgrounds, navigation/footer |
| Coffee Brown | #4A2C20 | Secondary dark surfaces, headings |
| Caramel | #B96F32 | Primary buttons, highlights, active states |
| Burnt Orange | #D98236 | Promotional accents and reward emphasis |
| Cream | #F7F0E5 | Main light background |
| Warm Beige | #E9D8C2 | Alternate sections and card surfaces |
| White | #FFFEFC | Cards and readable text areas |
| Muted Text | #75665B | Secondary text on light backgrounds |
| Border | #E3D4C4 | Subtle dividers and card borders |
| Success | #477A54 | Reward earned, successful stamp/transaction |

Contrast rules:
- Use Espresso or Coffee Brown text on Cream, Beige, and White.
- Use White or Cream text on Espresso and Coffee Brown.
- Use Espresso text on Caramel and Burnt Orange buttons when contrast is stronger; otherwise use White and verify contrast.
- Never use low-contrast beige text on cream.
- Do not use gradients as the default visual treatment. Use them only when they improve a specific visual element.

## Typography
Use Google Fonts:
- **Headings:** Oswald, weights 500–700. Use for bold, tall, condensed display headlines.
- **Body and interface:** DM Sans, weights 400–700. Use for paragraphs, navigation, labels, forms, and buttons.

Typography scale (desktop):
- Hero headline: 72–88px, line-height 0.95–1.05, weight 600–700
- H1: 56px, line-height 1.05
- H2: 40px, line-height 1.15
- H3: 28px, line-height 1.2
- H4: 22px, line-height 1.3
- Body large: 18px, line-height 1.6
- Body: 16px, line-height 1.6
- Small/body secondary: 14px, line-height 1.5
- Eyebrow/overline: 12px, line-height 1.4, letter spacing 0.12em, uppercase
- Button text: 14–16px, weight 600

Typography scale (mobile):
- Hero headline: 42–52px
- H1: 36px
- H2: 30px
- H3: 24px
- H4: 20px
- Body: 16px
- Small: 14px

Rules:
- Keep body text at 16px or larger wherever possible.
- Do not use long paragraphs with very wide line lengths; target 55–75 characters per line.
- Use consistent heading hierarchy. Do not skip heading levels for visual styling.
- Avoid all-caps for paragraphs. Reserve uppercase for short headings, labels, and buttons.

## Website structure and page content

### 1. Navigation
Logo: SIP & SOUL
Navigation: Home | Our Coffee | Rewards | Our Story | Contact
Right-side actions: Log In and **Join Rewards**
Mobile: compact menu with a prominent Join Rewards action.

### 2. Hero section
Eyebrow: FRESHLY BREWED, ALWAYS MADE WITH HEART
Headline: **LIFE IS BETTER WITH A GOOD CUP OF COFFEE.**
Supporting copy:
"From your first morning sip to your afternoon pick-me-up, we make every cup with carefully selected beans, thoughtful craft, and a little extra love."
Primary CTA: **Explore Our Coffee**
Secondary CTA: **Join the Rewards Club**
Small supporting note: "Your next favorite cup is waiting."
Visual direction: oversized iced latte or signature coffee image, floating coffee-bean details, deep espresso background, and a strong editorial composition. Keep text readable and avoid placing text over a busy part of the photo.

### 3. Featured coffee / menu section
Section eyebrow: THE DAILY FAVORITES
Heading: **A LITTLE SOMETHING TO LOVE**
Intro:
"Made fresh, served with care, and worth coming back for. Find your usual—or discover a new favorite."

Create 4 product cards with image, name, short description, price placeholder, and an Order Now or View Details action:
- **Brown Sugar Iced Latte** — "Smooth espresso, chilled milk, and a mellow brown sugar finish."
- **Caramel Cloud Cold Brew** — "Slow-steeped coffee topped with a light caramel cream."
- **Spanish Latte** — "Bold espresso balanced with creamy, lightly sweet milk."
- **Classic Americano** — "Clean, rich espresso flavor, served hot or over ice."

Do not invent final prices. Use editable placeholders such as "₱___" until the shop's actual menu pricing is supplied.

### 4. Brand story section
Eyebrow: MORE THAN YOUR DAILY COFFEE
Heading: **A GOOD CUP CAN MAKE AN ORDINARY DAY FEEL SPECIAL.**
Copy:
"We believe coffee is more than a drink. It is a pause between busy moments, a reason to catch up, and a small comfort you can look forward to. That is why we focus on good ingredients, careful preparation, and friendly service—one cup at a time."
CTA: **Get to Know Us**
Visual: warm café photography, coffee preparation, barista hands, or a welcoming shop interior.

### 5. Loyalty program feature section — the main conversion focus
Eyebrow: YOUR COFFEE ROUTINE, REWARDED
Heading: **EVERY CUP BRINGS YOU CLOSER TO A FREE ONE.**
Copy:
"Your favorite coffee should give a little something back. Join the SIP & SOUL Rewards Club, collect a stamp with every qualifying purchase, and enjoy a treat on us."

Show a large, attractive digital stamp card:
- Card title: SIP & SOUL REWARDS
- Instruction: BUY 9 DRINKS, GET YOUR 10TH DRINK FREE
- 10 clearly visible stamp positions
- First 9 positions represent earned stamps; the 10th is the reward position
- Example preview may show 6 of 9 stamps earned, clearly labelled as sample data
- Progress text: "6 of 9 stamps collected"
- CTA: **Join the Rewards Club**

Important: Treat the 10th drink as the reward, not as a paid stamp. Make the reward rule clear and editable in the admin settings. Do not imply that every product or purchase qualifies unless the business confirms it.

Explain the customer flow in three simple steps:
1. **Join** — Create a free account using your name, email, and password.
2. **Collect** — Show your member QR code when making a qualifying purchase. Staff confirms the transaction and adds the stamp.
3. **Redeem** — Once all 9 stamps are collected, redeem the free drink reward at the counter.

Add a short note: "Reward eligibility and exclusions are confirmed by the café. Stamps are added after a staff-verified purchase."

### 6. Rewards benefits
Heading: **A FEW MORE REASONS TO COME BACK**
Use 3 concise benefit cards:
- **A Free Drink** — "Your 10th qualifying drink is on us."
- **Member-Only Treats** — "Look out for occasional offers made for our rewards members."
- **Your Progress, In One Place** — "Check your stamps and reward status anytime."

Do not promise discounts, birthday rewards, or exclusive offers as active benefits unless they are configurable and approved by the shop.

### 7. Testimonials
Heading: **KIND WORDS, SHARED OVER COFFEE**
Use clearly marked placeholder testimonials until real customer reviews are provided. Do not present fabricated reviews as genuine. Example placeholder copy:
- "The perfect stop for my morning coffee. Great flavor and friendly service."
- "I love being able to track my stamps and know how close I am to my next free drink."
Label these as sample content in development, or leave the section ready for real reviews.

### 8. Final CTA
Heading: **YOUR NEXT FAVORITE CUP IS CLOSER THAN YOU THINK.**
Copy: "Come by for a good cup, and let every visit bring you closer to a little reward."
Buttons: **View the Menu** and **Join Rewards**

### 9. Footer
Include brand logo, short brand description, opening-hours placeholders, address placeholder, contact placeholders, social links, navigation links, and a small copyright line. Do not invent a real address, phone number, email, or social account.

## Loyalty system requirements

Build a real customer-facing loyalty experience, not just a decorative card.

### Customer features
- Register, log in, and log out
- Customer profile with name and email
- Unique customer/member ID
- Unique QR code for member identification
- Loyalty dashboard showing stamp count, progress, reward status, and transaction history
- Clear status labels: In Progress, Reward Available, Redeemed
- Responsive digital stamp card
- Reward redemption history
- Helpful empty states for new members
- Confirmation feedback after a stamp is added or a reward is redeemed

### Staff/admin features
- Secure staff/admin login and role-based access
- Search customer by name, email, or member ID
- Scan or enter the customer's member QR/member ID
- Record a qualifying purchase and add a stamp only after staff confirmation
- Prevent duplicate stamp submissions for the same transaction
- View customer stamp history and reward status
- Redeem an available reward and record who processed it
- Manage menu items and mark items available/unavailable
- Configure loyalty rules: qualifying products, stamps required, reward, exclusions, and campaign dates
- Basic dashboard: total members, stamps issued, rewards available, rewards redeemed
- Searchable transaction history

### Important loyalty logic
- Store each stamp as an individual transaction record with customer, staff member, timestamp, qualifying purchase/reference, and status.
- Never let a customer directly edit their stamp count from the browser.
- Validate stamp additions and redemptions on the server.
- Use database transactions for stamp and reward updates.
- Enforce the configured stamp threshold.
- Once the threshold is reached, mark one reward as available. Do not silently add extra stamps or issue duplicate rewards.
- When a reward is redeemed, record the redemption and reset or roll over progress according to the configured business rule.
- Make the reset/rollover rule configurable and document the selected behavior.
- Include audit records for staff actions that affect stamps and rewards.
- Protect customer data and use secure password hashing, session handling, input validation, and CSRF protection where applicable.
- QR codes should identify a member, not contain sensitive personal information. Require staff-side authorization before changing points/stamps.

## Design and UX requirements
- Mobile-first and fully responsive.
- The customer experience should be simple enough to use while standing at a café counter.
- Make the loyalty card visually prominent and easy to understand.
- Use generous spacing, strong contrast, clear buttons, and consistent card radii.
- Use high-quality, relevant coffee imagery. Avoid unrelated stock photos and repeated images.
- Use subtle transitions only; avoid excessive animation, parallax, glassmorphism, and distracting effects.
- Use semantic HTML, accessible labels, keyboard navigation, visible focus states, and meaningful alt text.
- Include loading, success, error, empty, and confirmation states.
- Keep the public marketing website visually distinct from the staff/admin interface while retaining the same brand tokens.

## Technical implementation instructions
First inspect the existing project, its framework, folder structure, package scripts, and current conventions. Do not replace or restructure working code unnecessarily.

Then:
1. Propose a short implementation plan.
2. Build the public website and customer loyalty experience.
3. Build staff/admin workflows.
4. Implement persistent data storage and server-side validation using the project's existing stack.
5. Add sample/demo data only where clearly identified as demo data.
6. Test responsive layouts and the complete loyalty flow.
7. Run the available lint, type-check, build, and test commands.
8. Fix errors introduced by the implementation.

Do not fake functionality with buttons that do nothing. If an external service or backend configuration is missing, clearly identify it and provide a working local/demo fallback without pretending that data is persistent.

## Acceptance checklist
- [ ] Homepage reflects the supplied coffee-shop visual direction.
- [ ] Colors and typography use the exact design tokens above.
- [ ] Headings and body text follow the responsive type scale.
- [ ] Menu cards and CTA buttons work.
- [ ] Customer can register and log in.
- [ ] Customer can view a unique member QR code and digital stamp card.
- [ ] Staff can identify a member and add a verified stamp.
- [ ] Duplicate transaction stamps are prevented.
- [ ] Reward becomes available at the configured threshold.
- [ ] Staff can redeem a reward and the action is recorded.
- [ ] Customer can view transaction and redemption history.
- [ ] Layout works on mobile, tablet, and desktop.
- [ ] Accessibility basics and validation states are implemented.
- [ ] No fake contact details, prices, or genuine-looking fabricated testimonials.
- [ ] Project build and tests pass, or remaining blockers are documented.

## Final instruction
Prioritize the coffee shop brand and the loyalty experience equally. The landing page should make visitors want the coffee; the loyalty experience should give them a clear reason to return. Make thoughtful design decisions, keep the interface polished and readable, and explain any assumptions before treating them as business rules.
