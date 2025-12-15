(() => {
  const DAY_MS = 24 * 60 * 60 * 1000;

  const currency = new Intl.NumberFormat(undefined, {
    style: 'currency',
    currency: 'USD',
    maximumFractionDigits: 0,
  });

  const isoDate = (d) => {
    const dt = new Date(d);
    dt.setHours(0, 0, 0, 0);
    return dt.toISOString().slice(0, 10);
  };

  const addDays = (d, days) => new Date(new Date(d).getTime() + days * DAY_MS);

  const parseISO = (iso) => new Date(`${iso}T00:00:00`);

  const clampToNumber = (value) => {
    if (value === '' || value === null || value === undefined) return null;
    const n = Number(value);
    return Number.isFinite(n) ? n : null;
  };

  const nightsBetween = (startIso, endIso) => {
    if (!startIso || !endIso) return 0;
    const start = parseISO(startIso);
    const end = parseISO(endIso);
    const diff = Math.round((end.getTime() - start.getTime()) / DAY_MS);
    return Math.max(0, diff);
  };

  const makeAvailability = ({
    start = new Date(),
    days = 90,
    bookedRate = 0.18,
    holdRate = 0.08,
  } = {}) => {
    const availability = {};

    for (let i = 0; i < days; i += 1) {
      const date = addDays(start, i);
      const key = isoDate(date);
      const r = Math.random();

      let status = 'available';
      if (r < bookedRate) status = 'booked';
      else if (r < bookedRate + holdRate) status = 'hold';

      availability[key] = status;
    }

    return availability;
  };

  const makeRoom = (room) => {
    const photos = room.photos?.length
      ? room.photos
      : Array.from({ length: 5 }, (_, i) =>
          `https://picsum.photos/seed/${encodeURIComponent(`${room.id}-${i}`)}/1100/700`,
        );

    return {
      cleaningFee: 35,
      taxRate: 0.1,
      serviceFeeRate: 0.06,
      ...room,
      photos,
      availability: makeAvailability({ days: 90, bookedRate: room.bookedRate ?? 0.16, holdRate: 0.08 }),
    };
  };

  const rooms = [
    makeRoom({
      id: 'r101',
      name: 'Harbor View King Suite',
      category: 'Suite',
      capacity: 2,
      sizeM2: 42,
      rating: 4.8,
      pricePerNight: 219,
      amenities: ['Wi‑Fi', 'Breakfast', 'Air conditioning', 'Ocean view', 'Kitchenette'],
      bookedRate: 0.22,
    }),
    makeRoom({
      id: 'r102',
      name: 'Garden Twin Room',
      category: 'Standard',
      capacity: 2,
      sizeM2: 26,
      rating: 4.4,
      pricePerNight: 139,
      amenities: ['Wi‑Fi', 'Air conditioning', 'Balcony', 'Coffee machine'],
    }),
    makeRoom({
      id: 'r201',
      name: 'Family Studio with Sofa Bed',
      category: 'Family',
      capacity: 4,
      sizeM2: 38,
      rating: 4.6,
      pricePerNight: 189,
      amenities: ['Wi‑Fi', 'Kitchenette', 'Mini fridge', 'Laundry access', 'Breakfast'],
      bookedRate: 0.2,
    }),
    makeRoom({
      id: 'r202',
      name: 'Accessible Queen Room',
      category: 'Standard',
      capacity: 2,
      sizeM2: 28,
      rating: 4.7,
      pricePerNight: 149,
      amenities: ['Wi‑Fi', 'Accessible', 'Roll-in shower', 'Air conditioning'],
    }),
    makeRoom({
      id: 'r301',
      name: 'Penthouse Terrace Suite',
      category: 'Premium',
      capacity: 3,
      sizeM2: 58,
      rating: 4.9,
      pricePerNight: 329,
      amenities: ['Wi‑Fi', 'Breakfast', 'Terrace', 'Ocean view', 'Kitchenette', 'Smart TV'],
      bookedRate: 0.28,
    }),
    makeRoom({
      id: 'r302',
      name: 'Compact Single Room',
      category: 'Economy',
      capacity: 1,
      sizeM2: 17,
      rating: 4.1,
      pricePerNight: 89,
      amenities: ['Wi‑Fi', 'Air conditioning', 'Desk'],
    }),
  ];

  const uniqueSorted = (arr) => [...new Set(arr)].sort((a, b) => a.localeCompare(b));

  const statusClass = (status) => {
    if (status === 'available') return 'status-available';
    if (status === 'hold') return 'status-hold';
    if (status === 'booked') return 'status-booked';
    return 'status-unknown';
  };

  const canSelectStatus = (status) => status === 'available';

  document.addEventListener('alpine:init', () => {
    Alpine.store('roomsStore', {
      rooms,

      view: 'grid',
      sortBy: 'priceAsc',

      filters: {
        search: '',
        priceMin: '',
        priceMax: '',
        capacity: '',
        categories: [],
        amenities: [],
      },

      activeRoomId: null,
      dateSelection: { start: null, end: null },

      currency(v) {
        return currency.format(v);
      },

      statusClass(status) {
        return statusClass(status);
      },

      isActiveCategory(category) {
        return this.filters.categories.includes(category);
      },

      isActiveAmenity(amenity) {
        return this.filters.amenities.includes(amenity);
      },

      toggleInArray(arr, value) {
        const idx = arr.indexOf(value);
        if (idx >= 0) arr.splice(idx, 1);
        else arr.push(value);
      },

      toggleCategory(category) {
        this.toggleInArray(this.filters.categories, category);
      },

      toggleAmenity(amenity) {
        this.toggleInArray(this.filters.amenities, amenity);
      },

      clearFilters() {
        this.filters.search = '';
        this.filters.priceMin = '';
        this.filters.priceMax = '';
        this.filters.capacity = '';
        this.filters.categories = [];
        this.filters.amenities = [];
      },

      openRoom(roomId) {
        this.activeRoomId = roomId;
        this.resetDateSelection();
        document.body.classList.add('modal-open');
      },

      closeRoom() {
        this.activeRoomId = null;
        this.resetDateSelection();
        document.body.classList.remove('modal-open');
      },

      resetDateSelection() {
        this.dateSelection = { start: null, end: null };
      },

      selectDate(iso) {
        if (!iso) return;

        const room = this.activeRoom;
        if (!room) return;

        const status = room.availability[iso] ?? 'unknown';
        if (!canSelectStatus(status)) return;

        const { start, end } = this.dateSelection;
        if (!start || (start && end)) {
          this.dateSelection = { start: iso, end: null };
          return;
        }

        if (parseISO(iso).getTime() <= parseISO(start).getTime()) {
          this.dateSelection = { start: iso, end: null };
          return;
        }

        const days = this.calendarDays;
        const startIdx = days.findIndex((d) => d.iso === start);
        const endIdx = days.findIndex((d) => d.iso === iso);
        if (startIdx < 0 || endIdx < 0) {
          this.dateSelection = { start: iso, end: null };
          return;
        }

        for (let i = startIdx; i <= endIdx; i += 1) {
          if (!canSelectStatus(days[i].status)) return;
        }

        this.dateSelection = { start, end: iso };
      },

      isSelected(iso) {
        return this.dateSelection.start === iso || this.dateSelection.end === iso;
      },

      isInRange(iso) {
        if (!iso) return false;

        const { start, end } = this.dateSelection;
        if (!start || !end) return false;

        const d = parseISO(iso).getTime();
        const a = parseISO(start).getTime();
        const b = parseISO(end).getTime();
        return d > Math.min(a, b) && d < Math.max(a, b);
      },

      availabilityPreview(room, days = 10) {
        const today = new Date();
        return Array.from({ length: days }, (_, i) => {
          const iso = isoDate(addDays(today, i));
          return { iso, status: room.availability[iso] ?? 'unknown' };
        });
      },

      pricing(room, nights) {
        const subtotal = nights * room.pricePerNight;
        const serviceFee = Math.round(subtotal * room.serviceFeeRate);
        const cleaningFee = room.cleaningFee;
        const taxBase = subtotal + serviceFee + cleaningFee;
        const tax = Math.round(taxBase * room.taxRate);
        const total = subtotal + serviceFee + cleaningFee + tax;

        return {
          nights,
          subtotal,
          serviceFee,
          cleaningFee,
          tax,
          total,
        };
      },

      get nightsSelected() {
        return nightsBetween(this.dateSelection.start, this.dateSelection.end);
      },

      get categories() {
        return uniqueSorted(this.rooms.map((r) => r.category));
      },

      get amenities() {
        return uniqueSorted(this.rooms.flatMap((r) => r.amenities));
      },

      get activeRoom() {
        return this.rooms.find((r) => r.id === this.activeRoomId) ?? null;
      },

      get filteredRooms() {
        const search = (this.filters.search ?? '').trim().toLowerCase();
        const min = clampToNumber(this.filters.priceMin);
        const max = clampToNumber(this.filters.priceMax);
        const capacity = clampToNumber(this.filters.capacity);
        const categories = this.filters.categories;
        const amenities = this.filters.amenities;

        const filtered = this.rooms.filter((room) => {
          if (min !== null && room.pricePerNight < min) return false;
          if (max !== null && room.pricePerNight > max) return false;
          if (capacity !== null && capacity > 0 && room.capacity < capacity) return false;

          if (categories.length && !categories.includes(room.category)) return false;

          if (amenities.length) {
            const set = new Set(room.amenities);
            for (const a of amenities) {
              if (!set.has(a)) return false;
            }
          }

          if (search) {
            const haystack = `${room.name} ${room.category} ${room.amenities.join(' ')}`.toLowerCase();
            if (!haystack.includes(search)) return false;
          }

          return true;
        });

        const sorted = [...filtered];
        const dir = this.sortBy;

        const compare = (a, b) => {
          if (dir === 'priceAsc') return a.pricePerNight - b.pricePerNight;
          if (dir === 'priceDesc') return b.pricePerNight - a.pricePerNight;
          if (dir === 'ratingDesc') return b.rating - a.rating;
          if (dir === 'sizeDesc') return b.sizeM2 - a.sizeM2;
          return 0;
        };

        sorted.sort(compare);
        return sorted;
      },

      get calendarDays() {
        const room = this.activeRoom;
        if (!room) return [];

        const start = new Date();
        start.setHours(0, 0, 0, 0);

        return Array.from({ length: 90 }, (_, i) => {
          const date = addDays(start, i);
          const iso = isoDate(date);
          const status = room.availability[iso] ?? 'unknown';
          return {
            iso,
            date,
            status,
            day: date.getDate(),
            month: date.toLocaleString(undefined, { month: 'short' }),
            dow: date.toLocaleString(undefined, { weekday: 'short' }),
            disabled: !canSelectStatus(status),
            isPlaceholder: false,
          };
        });
      },

      get calendarCells() {
        const days = this.calendarDays;
        if (!days.length) return [];

        const first = days[0].date;
        const mondayFirstIndex = (first.getDay() + 6) % 7;

        const lead = Array.from({ length: mondayFirstIndex }, () => ({
          iso: null,
          date: null,
          status: 'unknown',
          day: '',
          month: '',
          dow: '',
          disabled: true,
          isPlaceholder: true,
        }));

        const cells = [...lead, ...days];
        const trailing = (7 - (cells.length % 7)) % 7;

        const tail = Array.from({ length: trailing }, () => ({
          iso: null,
          date: null,
          status: 'unknown',
          day: '',
          month: '',
          dow: '',
          disabled: true,
          isPlaceholder: true,
        }));

        return [...cells, ...tail];
      },

      get dowLabels() {
        const base = new Date('2024-01-01T00:00:00');
        return Array.from({ length: 7 }, (_, i) =>
          addDays(base, i).toLocaleString(undefined, { weekday: 'short' }),
        );
      },

      get pricingForActiveRoom() {
        const room = this.activeRoom;
        if (!room) return null;

        const nights = this.nightsSelected;
        if (!nights) return null;
        return this.pricing(room, nights);
      },
    });
  });
})();
