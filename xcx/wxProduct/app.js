const netUtil = require("utils/netUtil.js");
App({
  onLaunch: function (options) {
    wx.setStorageSync('invite_userid', '')
    const vm = this
    // 判断是否由分享进入小程序
    if (options.scene == 1007 || options.scene == 1008) {
      this.globalData.share = true
      if (options.query.user_id){
        wx.setStorageSync('invite_userid', options.query.user_id)
      }
    } else {
      this.globalData.share = false
    };
    //获取状态栏的高度
    wx.getSystemInfo({
      success: res => {
        console.log(res)
        // 判断是不是 IOS 系统
        if (res.system.includes('iOS')) {
          vm.globalData.isIos = true
        } else {
          vm.globalData.isIos = false
        }
        //状态栏的高度
        vm.globalData.statusBarHeight = res.statusBarHeight
        if (res.model.includes('iPhone X')) {
          console.log("ipX系列")
          vm.globalData.isipX = true
        } else {
          vm.globalData.isipX = false
        }
      }
    })
  },
  // onShow(options){
  //   console.log(options)
  //   if (options.scene == 1089 || options.scene == 1001) {
  //     wx.removeStorageSync('shareObj')
  //     wx.reLaunch({
  //       url: '/pages/app-loading/app-loading',
  //     })
  //   }
  // },
  globalData: {
    isipX: false, // 是不是iPhoneX系列
    isIos: false,
    statusBarHeight: 0,// 状态栏的高度
    share: false,// 是否分享进来的
    // debug: __wxConfig.envVersion == "release" ? false: true,// 是否开发环境
    debug: false,// 是否开发环境
    token: '',
    page_url: 'https://www.chenxunkj.cn/appapi/',
    flie_url: 'https://www.chenxunkj.cn/appapi/',
    debuge_flie_url: 'http://xingqiutehuibu.rjniu.com/appapi/',
    debuge_page_url: 'http://xingqiutehuibu.rjniu.com/appapi/',
  },
  /** 监听函数的对象数组 */

  watchCallBack: {},

  /** 监听列表 */
  watchingKeys: [],

  /** 初始化 */
  init: function () {
    // 全局数据
    // this.globalData$ = Object.assign({}, this.globalData);
    this.watchingKeys = []
    this.watchCallBack = {}
  },

  /** 设置全局数据 */
  setGlobalData: function (obj) {
    Object.keys(obj).map(key => {
      this.globalData[key] = obj[key];
    });
  },

  /** watch函数 */
  watch$(key, cb) {
    this.watchCallBack = Object.assign({}, this.watchCallBack, {
      [key]: this.watchCallBack[key] || []
    })
    this.watchCallBack[key].push(cb);
    if (!this.watchingKeys.find(x => x === key)) {
      const that = this
      this.watchingKeys.push(key)
      let val = this.globalData[key]
      Object.defineProperty(this.globalData, key, {
        configurable: true,
        enumerable: true,
        set(value) {
          const old = that.globalData[key]
          val = value
          that.watchCallBack[key].map(func => func(val, old))
        },
        get() {
          return val
        }
      })
    }
  }
})