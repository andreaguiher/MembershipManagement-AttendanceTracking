(function (root) {
  "use strict";

  function dateInYear(year, month, day) {
    return new Date(Date.UTC(year, month - 1, day));
  }

  function addDays(date, days) {
    const result = new Date(date);
    result.setUTCDate(result.getUTCDate() + days);
    return result;
  }

  function sundayOnOrAfter(date) {
    return addDays(date, (7 - date.getUTCDay()) % 7);
  }

  const ordinalNames = [
    "First", "Second", "Third", "Fourth", "Fifth", "Sixth", "Seventh",
    "Eighth", "Ninth", "Tenth", "Eleventh", "Twelfth", "Thirteenth",
    "Fourteenth", "Fifteenth", "Sixteenth", "Seventeenth", "Eighteenth",
    "Nineteenth", "Twentieth", "Twenty-First", "Twenty-Second",
    "Twenty-Third", "Twenty-Fourth", "Twenty-Fifth", "Twenty-Sixth",
    "Twenty-Seventh", "Twenty-Eighth", "Twenty-Ninth", "Thirtieth"
  ];

  function firstSundayAfterChristmas(year) {
    const christmas = dateInYear(year, 12, 25);
    const daysUntilSunday = (7 - christmas.getUTCDay()) % 7 || 7;
    return addDays(christmas, daysUntilSunday);
  }

  function easterSunday(year) {
    const century = Math.floor(year / 100);
    const yearOfCentury = year % 100;
    const leapCycle = Math.floor(century / 4);
    const centuryRemainder = century % 4;
    const correction = Math.floor((century + 8) / 25);
    const lunarCorrection = Math.floor((century - correction + 1) / 3);
    const epact = (19 * (year % 19) + century - leapCycle - lunarCorrection + 15) % 30;
    const leapYearCycle = Math.floor(yearOfCentury / 4);
    const yearRemainder = yearOfCentury % 4;
    const weekdayCorrection = (32 + 2 * centuryRemainder + 2 * leapYearCycle - epact - yearRemainder) % 7;
    const fullMoonCorrection = Math.floor((year % 19 + 11 * epact + 22 * weekdayCorrection) / 451);
    const easterMonth = Math.floor((epact + weekdayCorrection - 7 * fullMoonCorrection + 114) / 31);
    const easterDay = ((epact + weekdayCorrection - 7 * fullMoonCorrection + 114) % 31) + 1;
    return dateInYear(year, easterMonth, easterDay);
  }

  function ordinal(number) {
    return ordinalNames[number - 1] || `${number}th`;
  }

  function formatSundayServiceName(value) {
    const title = String(value ?? "").trim();
    const match = /^(the\s+)?([a-z]+(?:[- ][a-z]+)*)\s+sunday\s+(after|of|in)\s+(pentecost|epiphany|easter|christmas|advent|lent)$/i.exec(title);
    if (!match) return title;

    const ordinalKey = match[2].replace(/[- ]/g, "").toLowerCase();
    const ordinalName = ordinalNames.find(
      (name) => name.replace(/[- ]/g, "").toLowerCase() === ordinalKey
    );
    if (!ordinalName) return title;

    const season = match[4].toLowerCase();
    const seasonName = season.charAt(0).toUpperCase() + season.slice(1);
    return `${match[1] ? "The " : ""}${ordinalName} Sunday ${match[3].toLowerCase()} ${seasonName}`;
  }

  function sundayName(date, year, easter, adventStart) {
    const month = date.getUTCMonth() + 1;
    const day = date.getUTCDate();
    const christmas = dateInYear(year, 12, 25);

    if (month === 1 && day === 1) return "Name of Jesus";
    if (month === 12 && day === 25) return "Christmas Day";
    if (month === 12 && day > 25) {
      const firstChristmasSunday = firstSundayAfterChristmas(year);
      const week = Math.floor((date - firstChristmasSunday) / 604800000) + 1;
      return `${ordinal(week)} Sunday of Christmas`;
    }

    if (month === 1 && day <= 5) {
      const firstChristmasSunday = firstSundayAfterChristmas(year - 1);
      const week = Math.floor((date - firstChristmasSunday) / 604800000) + 1;
      return `${ordinal(week)} Sunday of Christmas`;
    }

    if (month === 1 && day === 6) return "Epiphany of Our Lord";

    const baptismSunday = addDays(dateInYear(year, 1, 6), 7 - dateInYear(year, 1, 6).getUTCDay());
    const ashWednesday = addDays(easter, -46);
    const firstSundayOfLent = addDays(easter, -42);
    const transfigurationSunday = addDays(easter, -49);
    const palmSunday = addDays(easter, -7);
    const pentecost = addDays(easter, 49);
    const trinitySunday = addDays(easter, 56);

    if (date.getTime() === baptismSunday.getTime()) return "Baptism of Our Lord";

    if (date > baptismSunday && date < ashWednesday) {
      if (date.getTime() === transfigurationSunday.getTime()) return "Transfiguration of Our Lord";
      const week = Math.floor((date - baptismSunday) / 604800000) + 1;
      return `${ordinal(week)} Sunday after Epiphany`;
    }

    if (date >= firstSundayOfLent && date < palmSunday) {
      const week = Math.floor((date - firstSundayOfLent) / 604800000) + 1;
      return `${ordinal(week)} Sunday in Lent`;
    }
    if (date.getTime() === palmSunday.getTime()) return "Palm Sunday / Sunday of the Passion";

    if (date >= easter && date < pentecost) {
      const week = Math.floor((date - easter) / 604800000) + 1;
      return week === 1 ? "Easter Day" : `${ordinal(week)} Sunday of Easter`;
    }
    if (date.getTime() === pentecost.getTime()) return "Day of Pentecost";
    if (date.getTime() === trinitySunday.getTime()) return "The Holy Trinity";

    if (date.getTime() === addDays(adventStart, -7).getTime()) return "Christ the King / Reign of Christ";
    if (date >= trinitySunday && date < adventStart) {
      const week = Math.floor((date - pentecost) / 604800000);
      return `${ordinal(week)} Sunday after Pentecost`;
    }

    if (date >= adventStart && date < christmas) {
      const week = Math.floor((date - adventStart) / 604800000) + 1;
      return `${ordinal(week)} Sunday of Advent`;
    }

    return "Sunday";
  }

  function churchSundayCalendar(year) {
    if (!Number.isInteger(year) || year < 1900 || year > 9999) {
      throw new RangeError("Choose a year between 1900 and 9999.");
    }

    const easter = easterSunday(year);
    const adventStart = sundayOnOrAfter(dateInYear(year, 11, 27));
    const sundays = [];
    for (let date = dateInYear(year, 1, 1); date.getUTCFullYear() === year; date = addDays(date, 1)) {
      if (date.getUTCDay() !== 0) continue;
      sundays.push({
        date: date.toISOString().slice(0, 10),
        name: sundayName(date, year, easter, adventStart)
      });
    }
    return sundays;
  }

  root.churchSundayCalendar = churchSundayCalendar;
  root.formatSundayServiceName = formatSundayServiceName;
  if (typeof module !== "undefined" && module.exports) {
    module.exports = churchSundayCalendar;
  }
})(typeof window === "undefined" ? globalThis : window);
