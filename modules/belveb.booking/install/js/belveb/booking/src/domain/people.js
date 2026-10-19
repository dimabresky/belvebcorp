BX.namespace('Belveb.Booking.Domain');

(function (Domain) {
    Domain.Person = function (id, name) {
        if (id < 1 || !name) {
            throw new Error('Person id and name are required');
        }
        this.personId = id;
        this.personName = name;
    };

    Domain.Person.prototype.id = function () {
        return this.personId;
    };

    Domain.Person.prototype.name = function () {
        return this.personName;
    };

    Domain.Person.prototype.known = function () {
        return this.personId > 0;
    };

    Domain.Person.prototype.same = function (other) {
        return this.known() && other.known() && this.personId === other.id();
    };

    Domain.Person.prototype.view = function () {
        return {id: this.personId, name: this.personName};
    };

    Domain.Nobody = function () {
        this.personId = 0;
        this.personName = '';
    };

    Domain.Nobody.prototype = Object.create(Domain.Person.prototype);
    Domain.Nobody.prototype.known = function () {
        return false;
    };
    Domain.Nobody.prototype.same = function () {
        return false;
    };
    Domain.Nobody.prototype.id = function () {
        return 0;
    };
    Domain.Nobody.prototype.name = function () {
        return '';
    };
    Domain.Nobody.prototype.view = function () {
        return {id: 0, name: ''};
    };

    Domain.ParticipantList = function (people) {
        this.people = people.slice();
    };

    Domain.ParticipantList.prototype.count = function () {
        return this.people.length;
    };

    Domain.ParticipantList.prototype.countLabel = function () {
        var count = this.count();
        var mod10 = count % 10;
        var mod100 = count % 100;
        var word = BX.message('BELVEB_BOOKING_PEOPLE_MANY');
        if (mod10 === 1 && mod100 !== 11) {
            word = BX.message('BELVEB_BOOKING_PEOPLE_ONE');
        } else if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) {
            word = BX.message('BELVEB_BOOKING_PEOPLE_FEW');
        }

        return count + ' ' + word;
    };

    Domain.ParticipantList.prototype.has = function (person) {
        return this.people.some(function (current) {
            return current.same(person);
        });
    };

    Domain.ParticipantList.prototype.with = function (person) {
        if (person instanceof Domain.Nobody || this.has(person)) {
            return this;
        }
        return new Domain.ParticipantList(this.people.concat([person]));
    };

    Domain.ParticipantList.prototype.without = function (person) {
        return new Domain.ParticipantList(this.people.filter(function (current) {
            return !current.same(person);
        }));
    };

    Domain.ParticipantList.prototype.fitsIn = function (room) {
        return this.count() <= room.capacity();
    };

    Domain.ParticipantList.prototype.ratio = function (room) {
        return this.count() + '/' + room.capacity();
    };

    Domain.ParticipantList.prototype.same = function (other) {
        var self = this;
        return this.count() === other.count() && this.people.every(function (person) {
            return other.has(person);
        }) && other.people.every(function (person) {
            return self.has(person);
        });
    };

    Domain.ParticipantList.prototype.view = function () {
        return this.people.map(function (person) {
            return person.view();
        });
    };

    Domain.SeriesRule = function (rule, from, horizonDays) {
        var known = ['none', 'daily', 'weekly', 'monthly'];
        if (known.indexOf(rule) === -1) {
            throw new Error('Unknown series rule');
        }
        this.ruleName = rule;
        this.ruleFrom = from;
        this.horizon = horizonDays;
    };

    Domain.SeriesRule.prototype.rule = function () {
        return this.ruleName;
    };

    Domain.SeriesRule.prototype.label = function () {
        var date = this.ruleFrom.text();
        if (this.ruleName === 'daily') {
            return BX.message('BELVEB_BOOKING_REPEAT_DAILY_FROM').replace('#DATE#', date);
        }
        if (this.ruleName === 'weekly') {
            return BX.message('BELVEB_BOOKING_REPEAT_WEEKLY_FROM').replace('#DATE#', date);
        }
        if (this.ruleName === 'monthly') {
            return BX.message('BELVEB_BOOKING_REPEAT_MONTHLY_FROM').replace('#DATE#', date);
        }
        return BX.message('BELVEB_BOOKING_REPEAT_NONE');
    };

    Domain.SeriesRule.prototype.same = function (other) {
        return this.ruleName === other.rule() && this.ruleFrom.compare(other.ruleFrom) === 0;
    };

    Domain.SeriesRule.prototype.view = function () {
        return {rule: this.ruleName, from: this.ruleFrom.text(), label: this.label()};
    };
})(BX.Belveb.Booking.Domain);
