(() => {
  // js/modal/vue-shim.js
  var Vue = BX.Vue3;
  var Fragment = Vue.Fragment;
  var TransitionGroup = Vue.TransitionGroup;
  var customRef = Vue.customRef;
  var effectScope = Vue.effectScope;
  var getCurrentScope = Vue.getCurrentScope;
  var isReactive = Vue.isReactive;
  var isReadonly = Vue.isReadonly;
  var isRef = Vue.isRef;
  var isVNode = Vue.isVNode;
  var onBeforeMount = Vue.onBeforeMount;
  var onBeforeUpdate = Vue.onBeforeUpdate;
  var onScopeDispose = Vue.onScopeDispose;
  var onUnmounted = Vue.onUnmounted;
  var onUpdated = Vue.onUpdated;
  var shallowReadonly = Vue.shallowReadonly;
  var toRaw = Vue.toRaw;
  var toRefs = Vue.toRefs;
  var watchEffect = Vue.watchEffect;
  var Teleport = Vue.Teleport;
  var Transition = Vue.Transition;
  var computed = Vue.computed;
  var createBlock = Vue.createBlock;
  var createCommentVNode = Vue.createCommentVNode;
  var createElementBlock = Vue.createElementBlock;
  var createElementVNode = Vue.createElementVNode;
  var createTextVNode = Vue.createTextVNode;
  var createVNode = Vue.createVNode;
  var defineComponent = Vue.defineComponent;
  var getCurrentInstance = Vue.getCurrentInstance;
  var h = Vue.h;
  var hasInjectionContext = Vue.hasInjectionContext;
  var inject = Vue.inject;
  var markRaw = Vue.markRaw;
  var mergeProps = Vue.mergeProps;
  var nextTick = Vue.nextTick;
  var normalizeClass = Vue.normalizeClass;
  var normalizeProps = Vue.normalizeProps;
  var normalizeStyle = Vue.normalizeStyle;
  var onBeforeUnmount = Vue.onBeforeUnmount;
  var onMounted = Vue.onMounted;
  var openBlock = Vue.openBlock;
  var provide = Vue.provide;
  var reactive = Vue.reactive;
  var readonly = Vue.readonly;
  var ref = Vue.ref;
  var renderList = Vue.renderList;
  var renderSlot = Vue.renderSlot;
  var resolveDynamicComponent = Vue.resolveDynamicComponent;
  var shallowReactive = Vue.shallowReactive;
  var shallowRef = Vue.shallowRef;
  var ssrContextKey = Vue.ssrContextKey;
  var toDisplayString = Vue.toDisplayString;
  var toHandlers = Vue.toHandlers;
  var toRef = Vue.toRef;
  var toValue = Vue.toValue;
  var unref = Vue.unref;
  var useAttrs = Vue.useAttrs;
  var vShow = Vue.vShow;
  var warn = Vue.warn;
  var watch = Vue.watch;
  var withCtx = Vue.withCtx;
  var withDirectives = Vue.withDirectives;
  var withKeys = Vue.withKeys;
  var withModifiers = Vue.withModifiers;

  // node_modules/@vueuse/shared/dist/index.js
  var isClient = typeof window !== "undefined" && typeof document !== "undefined";
  var isWorker = typeof WorkerGlobalScope !== "undefined" && globalThis instanceof WorkerGlobalScope;
  var toString = Object.prototype.toString;
  var isObject = (val) => toString.call(val) === "[object Object]";
  function toArray(value) {
    return Array.isArray(value) ? value : [value];
  }
  function cacheStringFunction(fn) {
    const cache = /* @__PURE__ */ Object.create(null);
    return ((str) => {
      return cache[str] || (cache[str] = fn(str));
    });
  }
  var hyphenateRE = /\B([A-Z])/g;
  var hyphenate = cacheStringFunction((str) => str.replace(hyphenateRE, "-$1").toLowerCase());
  var camelizeRE = /-(\w)/g;
  var camelize = cacheStringFunction((str) => {
    return str.replace(camelizeRE, (_, c) => c ? c.toUpperCase() : "");
  });
  function watchImmediate(source, cb, options) {
    return watch(source, cb, {
      ...options,
      immediate: true
    });
  }

  // node_modules/@vueuse/core/dist/index.js
  var defaultWindow = isClient ? window : void 0;
  var defaultDocument = isClient ? window.document : void 0;
  var defaultNavigator = isClient ? window.navigator : void 0;
  var defaultLocation = isClient ? window.location : void 0;
  function unrefElement(elRef) {
    var _$el;
    const plain = toValue(elRef);
    return (_$el = plain === null || plain === void 0 ? void 0 : plain.$el) !== null && _$el !== void 0 ? _$el : plain;
  }
  function useEventListener(...args) {
    const register = (el, event, listener, options) => {
      el.addEventListener(event, listener, options);
      return () => el.removeEventListener(event, listener, options);
    };
    const firstParamTargets = computed(() => {
      const test = toArray(toValue(args[0])).filter((e) => e != null);
      return test.every((e) => typeof e !== "string") ? test : void 0;
    });
    return watchImmediate(() => {
      var _firstParamTargets$va, _firstParamTargets$va2;
      return [
        (_firstParamTargets$va = (_firstParamTargets$va2 = firstParamTargets.value) === null || _firstParamTargets$va2 === void 0 ? void 0 : _firstParamTargets$va2.map((e) => unrefElement(e))) !== null && _firstParamTargets$va !== void 0 ? _firstParamTargets$va : [defaultWindow].filter((e) => e != null),
        toArray(toValue(firstParamTargets.value ? args[1] : args[0])),
        toArray(unref(firstParamTargets.value ? args[2] : args[1])),
        toValue(firstParamTargets.value ? args[3] : args[2])
      ];
    }, ([raw_targets, raw_events, raw_listeners, raw_options], _, onCleanup) => {
      if (!(raw_targets === null || raw_targets === void 0 ? void 0 : raw_targets.length) || !(raw_events === null || raw_events === void 0 ? void 0 : raw_events.length) || !(raw_listeners === null || raw_listeners === void 0 ? void 0 : raw_listeners.length)) return;
      const optionsClone = isObject(raw_options) ? { ...raw_options } : raw_options;
      const cleanups = raw_targets.flatMap((el) => raw_events.flatMap((event) => raw_listeners.map((listener) => register(el, event, listener, optionsClone))));
      onCleanup(() => {
        cleanups.forEach((fn) => fn());
      });
    }, { flush: "post" });
  }
  function useDropZone(target, options = {}) {
    const isOverDropZone = shallowRef(false);
    const files = shallowRef(null);
    let counter = 0;
    let isValid = true;
    if (isClient) {
      var _options$multiple, _options$preventDefau;
      const _options = typeof options === "function" ? { onDrop: options } : options;
      const multiple = (_options$multiple = _options.multiple) !== null && _options$multiple !== void 0 ? _options$multiple : true;
      const preventDefaultForUnhandled = (_options$preventDefau = _options.preventDefaultForUnhandled) !== null && _options$preventDefau !== void 0 ? _options$preventDefau : false;
      const getFiles = (event) => {
        var _event$dataTransfer$f, _event$dataTransfer;
        const list = Array.from((_event$dataTransfer$f = (_event$dataTransfer = event.dataTransfer) === null || _event$dataTransfer === void 0 ? void 0 : _event$dataTransfer.files) !== null && _event$dataTransfer$f !== void 0 ? _event$dataTransfer$f : []);
        return list.length === 0 ? null : multiple ? list : [list[0]];
      };
      const checkDataTypes = (types) => {
        const dataTypes = unref(_options.dataTypes);
        if (typeof dataTypes === "function") return dataTypes(types);
        if (!(dataTypes === null || dataTypes === void 0 ? void 0 : dataTypes.length)) return true;
        if (types.length === 0) return false;
        return types.every((type) => dataTypes.some((allowedType) => type.includes(allowedType)));
      };
      const checkValidity = (items) => {
        if (_options.checkValidity) return _options.checkValidity(items);
        const types = Array.from(items !== null && items !== void 0 ? items : []).map((item) => item.type);
        const dataTypesValid = checkDataTypes(types);
        const multipleFilesValid = multiple || items.length <= 1;
        return dataTypesValid && multipleFilesValid;
      };
      const isSafari = () => /^(?:(?!chrome|android).)*safari/i.test(navigator.userAgent) && !("chrome" in window);
      const handleDragEvent = (event, eventType) => {
        var _event$dataTransfer2, _ref;
        const dataTransferItemList = (_event$dataTransfer2 = event.dataTransfer) === null || _event$dataTransfer2 === void 0 ? void 0 : _event$dataTransfer2.items;
        isValid = (_ref = dataTransferItemList && checkValidity(dataTransferItemList)) !== null && _ref !== void 0 ? _ref : false;
        if (preventDefaultForUnhandled) event.preventDefault();
        if (!isSafari() && !isValid) {
          if (event.dataTransfer) event.dataTransfer.dropEffect = "none";
          return;
        }
        event.preventDefault();
        if (event.dataTransfer) event.dataTransfer.dropEffect = "copy";
        const currentFiles = getFiles(event);
        switch (eventType) {
          case "enter":
            var _options$onEnter;
            counter += 1;
            isOverDropZone.value = true;
            (_options$onEnter = _options.onEnter) === null || _options$onEnter === void 0 || _options$onEnter.call(_options, null, event);
            break;
          case "over":
            var _options$onOver;
            (_options$onOver = _options.onOver) === null || _options$onOver === void 0 || _options$onOver.call(_options, null, event);
            break;
          case "leave":
            var _options$onLeave;
            counter -= 1;
            if (counter === 0) isOverDropZone.value = false;
            (_options$onLeave = _options.onLeave) === null || _options$onLeave === void 0 || _options$onLeave.call(_options, null, event);
            break;
          case "drop":
            counter = 0;
            isOverDropZone.value = false;
            if (isValid) {
              var _options$onDrop;
              files.value = currentFiles;
              (_options$onDrop = _options.onDrop) === null || _options$onDrop === void 0 || _options$onDrop.call(_options, currentFiles, event);
            }
        }
      };
      useEventListener(target, "dragenter", (event) => handleDragEvent(event, "enter"));
      useEventListener(target, "dragover", (event) => handleDragEvent(event, "over"));
      useEventListener(target, "dragleave", (event) => handleDragEvent(event, "leave"));
      useEventListener(target, "drop", (event) => handleDragEvent(event, "drop"));
    }
    return {
      files,
      isOverDropZone
    };
  }
  var DEFAULT_UNITS = [
    {
      max: 6e4,
      value: 1e3,
      name: "second"
    },
    {
      max: 276e4,
      value: 6e4,
      name: "minute"
    },
    {
      max: 72e6,
      value: 36e5,
      name: "hour"
    },
    {
      max: 5184e5,
      value: 864e5,
      name: "day"
    },
    {
      max: 24192e5,
      value: 6048e5,
      name: "week"
    },
    {
      max: 28512e6,
      value: 2592e6,
      name: "month"
    },
    {
      max: Number.POSITIVE_INFINITY,
      value: 31536e6,
      name: "year"
    }
  ];

  // js/docs/entry.js
  BX.namespace("BelvebDocs");
  BX.BelvebDocs.useDropZone = useDropZone;
})();
